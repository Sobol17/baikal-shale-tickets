<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Bookings\Data\BookingStatus;
use App\Modules\Bookings\Events\BookingPaid;
use App\Modules\Notifications\ReservationNotices;
use App\Modules\Payments\Data\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Stays\StayWorkflow;
use Illuminate\Support\Facades\DB;

class MarkPaymentPaidAction
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(Payment $payment, array $payload = []): Payment
    {
        $paidBooking = null;

        $payment = DB::transaction(function () use ($payment, $payload, &$paidBooking): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $booking = $payment->booking()->lockForUpdate()->firstOrFail();
            $wasPaid = $booking->status === BookingStatus::Paid;
            $paidAt = now();

            $firstConfirmation = $payment->status !== PaymentStatus::Paid;
            if ($firstConfirmation) {
                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'raw_response' => array_replace($payment->raw_response ?? [], $payload),
                    'paid_at' => $payment->paid_at ?? $paidAt,
                ]);
            }

            if ($wasPaid && $firstConfirmation) {
                app(ReservationNotices::class)->send('Получена повторная оплата. Проверьте платежи бронирования', $booking, $booking->stay, guest: false);
            }
            if (! $wasPaid) {
                $booking->update([
                    'status' => BookingStatus::Paid,
                    'paid_at' => $booking->paid_at ?? $paidAt,
                ]);

                if ($booking->stay) {
                    app(StayWorkflow::class)->paid($booking->stay, $payment);
                }
                $paidBooking = $booking->refresh();
                if ($booking->stay?->state !== 'review') {
                    app(ReservationNotices::class)->send('Получена предоплата за экскурсию', $booking, $booking->stay, guest: false);
                }
            }

            return $payment->refresh();
        });

        if ($paidBooking !== null) {
            BookingPaid::dispatch($paidBooking);
        }

        return $payment;
    }
}
