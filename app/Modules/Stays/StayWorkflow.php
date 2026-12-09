<?php

namespace App\Modules\Stays;

use App\Modules\Bookings\Data\BookingStatus;
use App\Modules\Notifications\ReservationNotices;
use App\Modules\Payments\Models\Payment;
use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\Models\StayTerms;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StayWorkflow
{
    public function __construct(private readonly ReservationNotices $notices) {}

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['stay' => $message]);
        }
    }

    private function locked(Stay $stay): Stay
    {
        $stay->booking()->lockForUpdate()->first();

        return Stay::lockForUpdate()->findOrFail($stay->id);
    }

    public function manual(array $data): Stay
    {
        return DB::transaction(function () use ($data) {
            $stay = Stay::create([...collect($data)->only(['name', 'phone', 'email', 'comment', 'arrival', 'departure', 'residents'])->all(),
                'source' => $data['source'], 'state' => 'confirmed']);
            $this->allocate($stay, $data, 'confirmed', null);
            if ($stay->source !== 'maintenance') {
                $this->notices->send('Оформлена бронь проживания', null, $stay);
            }

            return $stay;
        }, 3);
    }

    public function offer(Stay $stay, array $data): void
    {
        DB::transaction(function () use ($stay, $data) {
            $stay = $this->locked($stay);
            $this->require(! in_array($stay->state, ['cancelled', 'excursion_only'], true), 'Эта заявка закрыта.');
            $old = $stay->confirmed();
            $trip = $data['trip_date'] ?? $stay->booking?->excursion_date?->toDateString();
            if ($trip) {
                $this->tripAvailable($stay, $trip);
            }
            $data['trip_date'] = $trip;
            $sameDates = $data['arrival'] === ($old?->arrival ?? $stay->arrival) && $data['departure'] === ($old?->departure ?? $stay->departure) && $trip === ($old?->trip_date ?? $stay->original_trip_date);
            $direct = $old && $sameDates && (int) $data['price_cents'] === (int) $old->price_cents;
            $this->require($stay->email || $direct || ! empty($data['consent']), 'Для гостя без почты подтвердите согласование изменений.');
            if (! $stay->email && ! empty($data['consent'])) {
                $direct = true;
            }
            $this->release($stay, 'held');
            $expires = $direct ? null : $this->deadline($data);
            $this->allocate($stay, $data, $direct ? 'confirmed' : 'held', $expires);
            if ($direct) {
                $old?->update(['status' => 'released']);
                $stay->update(['state' => 'confirmed']);
            } else {
                $needsConsent = $old || ! $sameDates || $stay->booking?->isPaid();
                $stay->update(['state' => $needsConsent ? 'offered' : 'payable']);
            }
            $this->notices->send('Ответ Шале по бронированию', $stay->booking, $stay);
        }, 3);
    }

    private function deadline(array $data): Carbon
    {
        $now = now('Asia/Irkutsk');
        $first = min($data['arrival'], $data['trip_date'] ?? $data['arrival']);
        $next = $now->copy()->addDay();
        if ($first <= $next->toDateString()) {
            $this->require(! empty($data['deadline']), 'Для ближайшего заезда или экскурсии укажите время окончания резерва по Иркутску.');
        }
        $until = empty($data['deadline']) ? $next : Carbon::parse($data['deadline'], 'Asia/Irkutsk');
        $this->require($until->greaterThan($now) && $until->lessThanOrEqualTo($next) && $until->toDateString() <= $first, 'Срок должен быть в будущем, в пределах 24 часов и до начала поездки.');

        return $until->setTimezone(config('app.timezone'));
    }

    private function allocate(Stay $stay, array $data, string $status, ?Carbon $until): StayTerms
    {
        $this->require($data['arrival'] >= today('Asia/Irkutsk')->toDateString() && $data['arrival'] < $data['departure'], 'Проверьте даты заезда и выезда.');
        $ids = array_unique($data['rooms']);
        $rooms = Room::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
        $this->require($rooms->isNotEmpty() && $rooms->count() === count($ids) && $rooms->sum('capacity') >= $stay->residents, 'Недостаточная вместимость выбранных номеров.');
        $busy = StayTerms::occupying()->where('stay_id', '!=', $stay->id)->where('arrival', '<', $data['departure'])->where('departure', '>', $data['arrival'])->whereHas('rooms', fn ($q) => $q->whereIn('rooms.id', $ids))->exists();
        $this->require(! $busy, 'Один из номеров уже занят в выбранный период.');
        $terms = $stay->terms()->create(['status' => $status, 'arrival' => $data['arrival'], 'departure' => $data['departure'], 'trip_date' => $data['trip_date'] ?? null, 'price_cents' => $data['price_cents'], 'expires_at' => $until]);
        $terms->rooms()->attach($ids);

        return $terms;
    }

    /** Lock the same inventory rows used for allocation before reading the deadline. */
    private function lockHeld(Stay $stay): ?StayTerms
    {
        $held = $stay->terms()->where('status', 'held')->latest('id')->first();
        if (! $held) {
            return null;
        }
        Room::whereKey($held->rooms()->pluck('rooms.id'))->orderBy('id')->lockForUpdate()->get();

        return $held->expires_at->isFuture() ? $held : null;
    }

    private function tripAvailable(Stay $stay, string $date): void
    {
        $tour = $stay->booking?->excursion;
        $this->require($tour && $tour->canBookOn($date), 'Дата экскурсии недоступна. Выберите другую.');
    }

    private function release(Stay $stay, string $status): void
    {
        $stay->terms()->where('status', $status)->update(['status' => 'released']);
    }

    public function decide(Stay $stay, string $decision, ?string $date = null, ?int $termsId = null): void
    {
        DB::transaction(function () use ($stay, $decision, $date, $termsId) {
            $stay = $this->locked($stay);
            $held = $this->lockHeld($stay);
            if (in_array($decision, ['accept', 'decline', 'excursion'], true)) {
                $this->require($held?->id === $termsId, 'Предложение изменилось. Проверьте актуальные условия.');
            }
            $state = $stay->currentState();
            $old = $stay->confirmed();
            if ($decision === 'accept') {
                $terms = $held;
                $this->require($terms && $state === 'offered', 'Предложение больше недоступно.');
                if ($terms->trip_date) {
                    $this->tripAvailable($stay, $terms->trip_date);
                    $stay->booking->update(['excursion_date' => $terms->trip_date]);
                }
                if ($old || ! $stay->booking_id || $stay->booking->isPaid()) {
                    $old?->update(['status' => 'released']);
                    $terms->update(['status' => 'confirmed', 'expires_at' => null]);
                    $stay->update(['state' => 'confirmed']);
                } else {
                    $stay->update(['state' => 'payable']);
                }
            } elseif ($decision === 'retry') {
                $this->require($state === 'expired', 'Повторный запрос пока недоступен.');
                $this->release($stay, 'held');
                $stay->update(['state' => 'requested']);
            } elseif ($decision === 'excursion') {
                $this->require($stay->booking && ! $old && in_array($state, ['requested', 'offered', 'payable', 'expired', 'unavailable', 'review'], true), 'Эта операция недоступна.');
                $trip = $stay->booking->excursion->canBookOn($stay->original_trip_date) ? $stay->original_trip_date : ($date ?: $stay->original_trip_date);
                $this->tripAvailable($stay, $trip);
                $this->release($stay, 'held');
                $stay->booking->update(['excursion_date' => $trip]);
                $stay->update(['state' => 'excursion_only']);
            } elseif ($decision === 'decline') {
                $this->require(in_array($state, ['requested', 'unavailable', 'offered', 'expired', 'payable'], true), 'Эта операция недоступна.');
                $this->release($stay, 'held');
                $stay->update(['state' => $old ? 'confirmed' : 'cancelled']);
                if (! $old && $stay->booking && ! $stay->booking->isPaid()) {
                    $stay->booking->update(['status' => BookingStatus::Cancelled]);
                }
            } elseif ($decision === 'unavailable') {
                $this->require(! $old && in_array($state, ['requested', 'expired', 'review', 'offered', 'payable'], true), 'Эта операция недоступна.');
                $this->release($stay, 'held');
                $stay->update(['state' => 'unavailable']);
            } elseif ($decision === 'cancel-stay') {
                $this->release($stay, 'held');
                $this->release($stay, 'confirmed');
                $stay->update(['state' => $stay->booking_id ? 'excursion_only' : 'cancelled']);
            } else {
                abort(422);
            }
            $this->notices->send('Обновление бронирования', $stay->booking?->refresh(), $stay);
        }, 3);
    }

    public function updateContact(Stay $stay, array $data): void
    {
        DB::transaction(function () use ($stay, $data) {
            $stay = $this->locked($stay);
            $stay->update($data);
            $booking = $stay->booking;
            $booking?->update(['customer_name' => $stay->name, 'customer_phone' => $stay->phone ?? $booking->customer_phone, 'customer_email' => $stay->email]);
            if ($stay->source !== 'maintenance') {
                $this->notices->send('Контакты бронирования обновлены', $booking, $stay);
            }
        });
    }

    /** Called inside the payment transaction with the booking row locked. */
    public function paid(Stay $stay, Payment $payment): void
    {
        $stay = Stay::lockForUpdate()->findOrFail($stay->id);
        if ($stay->state === 'excursion_only' || $stay->confirmed()) {
            return;
        }
        $terms = $this->lockHeld($stay);
        if ($stay->state === 'payable' && $terms && (int) $payment->terms_id === $terms->id) {
            $terms->update(['status' => 'confirmed', 'expires_at' => null]);
            $stay->update(['state' => 'confirmed']);
        } else {
            $this->release($stay, 'held');
            $stay->update(['state' => 'review']);
            $this->notices->send('Оплата получена. Требуется проверка номера', $stay->booking, $stay, guest: false);
        }
    }
}
