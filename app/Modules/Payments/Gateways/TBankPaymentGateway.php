<?php

namespace App\Modules\Payments\Gateways;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentInitializationResult;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Support\TBankToken;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TBankPaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly TBankToken $tokens,
    ) {}

    public function initialize(Payment $payment): PaymentInitializationResult
    {
        $payment->loadMissing('booking.excursion');
        $booking = $payment->booking;
        $excursion = $booking->excursion;
        $adultDeposit = $booking->adult_deposit_cents;
        $childDeposit = $booking->child_deposit_cents;
        $items = [];

        if ($booking->adult_tickets_count > 0) {
            $items[] = [
                'Name' => str($excursion->title.' - взрослый билет')->limit(128, '')->toString(),
                'Price' => $adultDeposit,
                'Quantity' => $booking->adult_tickets_count,
                'Amount' => $adultDeposit * $booking->adult_tickets_count,
                'Tax' => config('services.tbank.tax'),
                'PaymentMethod' => config('services.tbank.payment_method'),
                'PaymentObject' => config('services.tbank.payment_object'),
            ];
        }

        if ($booking->child_tickets_count > 0) {
            $items[] = [
                'Name' => str($excursion->title.' - детский билет')->limit(128, '')->toString(),
                'Price' => $childDeposit,
                'Quantity' => $booking->child_tickets_count,
                'Amount' => $childDeposit * $booking->child_tickets_count,
                'Tax' => config('services.tbank.tax'),
                'PaymentMethod' => config('services.tbank.payment_method'),
                'PaymentObject' => config('services.tbank.payment_object'),
            ];
        }

        // Legacy bookings stored the total deposit but not the original ticket tariffs.
        if ($adultDeposit === null || $childDeposit === null) {
            $items = [array_replace($items[0], ['Name' => str($excursion->title.' — предоплата за экскурсию')->limit(128, '')->toString(), 'Quantity' => 1, 'Price' => $payment->amount_cents, 'Amount' => $payment->amount_cents])];
        }
        $payload = [
            'TerminalKey' => config('services.tbank.terminal_key'),
            'Amount' => $payment->amount_cents,
            'OrderId' => $booking->payments()->where('id', '<', $payment->id)->exists() ? $booking->uuid.'-'.$payment->id : $booking->uuid,
            'Description' => str($excursion->title)->limit(140, '')->toString(),
            'PayType' => 'O',
            'Language' => 'ru',
            'OperationInitiatorType' => '0',
            'NotificationURL' => config('services.tbank.notification_url'),
            'SuccessURL' => route('payment.success', ['booking' => $booking->uuid]),
            'FailURL' => route('payment.fail', ['booking' => $booking->uuid]),
            'DATA' => [
                'booking_uuid' => $booking->uuid,
                'payment_id' => (string) $payment->id,
            ],
            'Receipt' => [
                'Email' => $booking->customer_email,
                'Phone' => $booking->customer_phone,
                'Taxation' => config('services.tbank.taxation'),
                'Items' => $items,
            ],
        ];
        $payload['Token'] = $this->tokens->make($payload, (string) config('services.tbank.password'));

        $response = Http::asJson()
            ->acceptJson()
            ->withOptions(['verify' => config('services.tbank.ca_bundle') ?: true])
            ->timeout((int) config('services.tbank.timeout', 10))
            ->post(rtrim((string) config('services.tbank.api_url'), '/').'/v2/Init', $payload)
            ->throw()
            ->json();

        if (($response['Success'] ?? false) !== true || blank($response['PaymentURL'] ?? null)) {
            throw new RuntimeException((string) ($response['Message'] ?? 'T-Bank payment initialization failed.'));
        }

        return new PaymentInitializationResult(
            providerPaymentId: (string) $response['PaymentId'],
            paymentUrl: (string) $response['PaymentURL'],
            requestPayload: $payload,
            responsePayload: $response,
        );
    }
}
