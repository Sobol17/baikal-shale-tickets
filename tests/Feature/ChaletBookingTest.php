<?php

use App\Modules\Bookings\Models\Booking;
use App\Modules\Excursions\Models\Excursion;
use App\Modules\Notifications\Mail\ReservationNotice;
use App\Modules\Payments\Actions\MarkPaymentPaidAction;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Mail;

it('requests accommodation without opening a payment and keeps excursion prepayment separate', function () {
    Mail::fake();
    $tour = Excursion::factory()->create(['allows_stay' => true, 'adult_price_cents' => 300000]);
    $payload = bookingPayload($tour, adultTickets: 2, childTickets: 0) + [
        'request_stay' => 1, 'arrival' => today()->addDay()->toDateString(),
        'departure' => today()->addDays(3)->toDateString(), 'residents' => 1,
    ];
    $this->post(route('bookings.store'), $payload)->assertSessionHasNoErrors();
    $booking = Booking::firstOrFail();
    expect($booking->amount_cents)->toBe(60000)
        ->and($booking->payments()->count())->toBe(0)
        ->and($booking->stay->state)->toBe('requested');
});

it('sends separate guest and owner notices as soon as a regular excursion is booked', function () {
    Mail::fake();
    $tour = Excursion::factory()->create();
    $this->post(route('bookings.store'), bookingPayload($tour))->assertSessionHasNoErrors();
    $b = Booking::firstOrFail();
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo('info@baikalvisa.ru') && count($m->to) === 1 && $m->details['Телефон'] === $b->customer_phone && $m->details['Экскурсия'] === $tour->title);
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo($b->customer_email) && count($m->to) === 1 && $m->link === route('bookings.show', $b));
});

it('alerts the owner once for an additional paid attempt while webhook retries stay idempotent', function () {
    Mail::fake();
    $b = Booking::factory()->create();
    $action = app(MarkPaymentPaidAction::class);
    $first = Payment::factory()->for($b)->create();
    $second = Payment::factory()->for($b)->create();
    $action->handle($first);
    $action->handle($second);
    $action->handle($second);
    $duplicates = Mail::queued(ReservationNotice::class, fn ($m) => str_contains($m->heading, 'повторная оплата'));
    expect($duplicates)->toHaveCount(1)->and($duplicates->first()->hasTo('info@baikalvisa.ru'))->toBeTrue();
});
