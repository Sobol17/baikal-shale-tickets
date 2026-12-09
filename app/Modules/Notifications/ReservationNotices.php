<?php

namespace App\Modules\Notifications;

use App\Modules\Bookings\Models\Booking;
use App\Modules\Notifications\Mail\ReservationNotice;
use App\Modules\Stays\Models\Stay;
use Illuminate\Support\Facades\Mail;

class ReservationNotices
{
    public function send(string $heading, ?Booking $booking, ?Stay $stay, bool $owner = true, bool $guest = true): void
    {
        $info = [];
        if ($booking) {
            $info = ['Бронь' => $booking->uuid, 'Экскурсия' => $booking->excursion->title, 'Дата экскурсии' => $booking->excursion_date->format('d.m.Y'),
                'Билеты' => "Взрослые: {$booking->adult_tickets_count}, дети: {$booking->child_tickets_count}", 'Всего участников' => $booking->seats_count,
                'Стоимость экскурсии' => $this->money($booking->totalCents()), 'Предоплата за экскурсию' => $this->money($booking->amount_cents),
                'Перед экскурсией' => $booking->totalCents() === null ? null : $this->money($booking->totalCents() - $booking->amount_cents), 'Статус оплаты' => $booking->status->label()];
        }
        if ($stay) {
            $terms = $stay->held() ?? $stay->confirmed();
            $info += ['Проживание' => $stay->label(), 'Заезд' => $terms?->arrival ?? $stay->arrival, 'Выезд' => $terms?->departure ?? $stay->departure,
                'Проживающих' => $stay->residents, 'Номера' => $terms?->rooms->pluck('name')->join(', '),
                'Дата экскурсии по предложению' => $terms?->trip_date,
                'При заселении' => $terms ? $this->money($terms->price_cents) : null,
                'Ответ или оплата до' => $terms?->expires_at?->timezone('Asia/Irkutsk')->format('d.m.Y H:i').''];
            if (! empty($info['Ответ или оплата до'])) {
                $info['Ответ или оплата до'] .= ' (Иркутск)';
            }
        }
        if ($stay?->currentState() === 'requested') {
            $info['Следующий шаг'] = 'Спасибо за заявку! Проверим наличие номера и пришлём ответ на вашу почту.';
        }
        $email = $stay?->email ?? $booking?->customer_email;
        $info += ['ФИО' => $stay?->name ?? $booking?->customer_name, 'Телефон' => $stay?->phone ?? $booking?->customer_phone, 'Почта' => $email];
        if ($owner) {
            Mail::to(config('services.reservations.email'))->queue((new ReservationNotice($heading, $info, $stay ? route('filament.admin.pages.chalet-calendar', ['stay' => $stay, 'week' => $terms?->arrival ?? $stay->arrival]) : url('/admin/bookings')))->afterCommit());
        }
        if ($guest && $email) {
            Mail::to($email)->queue((new ReservationNotice($heading, $info, $booking ? route('bookings.show', $booking) : route('guest.stay', $stay)))->afterCommit());
        }
    }

    private function money(?int $cents): ?string
    {
        if ($cents === null) {
            return null;
        }

        return number_format($cents / 100, 2, ',', ' ').' ₽';
    }
}
