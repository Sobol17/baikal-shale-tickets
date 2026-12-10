<?php

use App\Models\User;
use App\Modules\Bookings\Models\Booking;
use App\Modules\Excursions\Models\Excursion;
use App\Modules\Notifications\Mail\ReservationNotice;
use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\RoomAvailability;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->arrival = today('Asia/Irkutsk')->addDays(8)->toDateString();
    $this->departure = today('Asia/Irkutsk')->addDays(10)->toDateString();
    $this->rooms = [Room::create(['name' => '101', 'capacity' => 2])->id, Room::create(['name' => '102', 'capacity' => 2])->id];
    $this->terms = ['arrival' => $this->arrival, 'departure' => $this->departure, 'rooms' => $this->rooms, 'price' => '9000.00'];
});

it('accepts a manual reservation and prevents a second overlapping stay or maintenance closure', function () {
    $manual = $this->terms + ['source' => 'manual', 'name' => 'Анна', 'email' => 'anna@example.test', 'residents' => 3];
    $this->post(route('chalet.manual'), $manual)->assertSessionHasNoErrors();
    $stay = Stay::firstOrFail();
    $this->get(route('filament.admin.pages.chalet-calendar', ['stay' => $stay, 'week' => $this->arrival]))->assertOk()->assertSee('101')->assertSee('Анна');
    $this->post(route('chalet.manual'), [...$manual, 'source' => 'maintenance'])->assertSessionHasErrors('stay');
    $this->post(route('chalet.manual'), [...$manual, 'arrival' => $this->departure, 'departure' => today()->addDays(13)->toDateString()])->assertSessionHasNoErrors();
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo('info@baikalvisa.ru') && $m->details['Номера'] === '101, 102');
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo('anna@example.test'));
    $this->withSession(['guest_email' => 'anna@example.test'])->get(route('guest.stay', $stay))->assertOk()->assertSee('9 000,00');
    $this->withSession(['guest_email' => 'other@example.test'])->get(route('guest.stay', $stay))->assertNotFound();
});

it('takes only the excursion deposit and preserves the original rooms during a paid move', function () {
    $tour = Excursion::factory()->create(['allows_stay' => true, 'adult_price_cents' => 300000]);
    $data = bookingPayload($tour, $this->arrival, 2, 0) + ['request_stay' => 1, 'arrival' => $this->arrival, 'departure' => $this->departure, 'residents' => 3];
    $this->post(route('bookings.store'), $data)->assertRedirect(route('guest.received'));
    $b = Booking::firstOrFail();
    $stay = $b->stay;
    $this->post(route('chalet.change', $stay), $this->terms + ['mode' => 'offer'])->assertSessionHasNoErrors();
    $this->withSession(['guest_email' => $b->customer_email])->get(route('bookings.show', $b))->assertOk()->assertSee('600,00')->assertSee('9 000,00');
    $this->post(route('guest.pay', $b), ['terms_id' => $stay->held()->id])->assertRedirect();
    $this->get($b->latestPayment()->payment_url)->assertRedirect();
    expect($stay->refresh()->currentState())->toBe('confirmed');
    $move = [...$this->terms, 'arrival' => today()->addDays(15)->toDateString(), 'departure' => today()->addDays(18)->toDateString(), 'mode' => 'offer'];
    $this->post(route('chalet.change', $stay), $move)->assertSessionHasNoErrors();
    $this->get(route('bookings.show', $b))->assertSee($move['arrival'])->assertSee($this->arrival);
    $this->travel(25)->hours();
    expect($stay->refresh()->currentState())->toBe('confirmed')->and($stay->confirmed()->arrival)->toBe($this->arrival);
    $this->post(route('chalet.change', $stay), $move)->assertSessionHasNoErrors();
    $this->post(route('guest.decide', $stay), ['decision' => 'accept', 'terms_id' => $stay->held()->id])->assertSessionHasNoErrors();
    expect($stay->refresh()->confirmed()->arrival)->toBe($move['arrival'])->and($b->payments()->count())->toBe(1);
});

it('records a late payment without taking rooms already occupied by another guest', function () {
    $tour = Excursion::factory()->create(['allows_stay' => true]);
    $this->post(route('bookings.store'), bookingPayload($tour, $this->arrival) + ['request_stay' => 1, 'arrival' => $this->arrival, 'departure' => $this->departure, 'residents' => 2]);
    $b = Booking::firstOrFail();
    $stay = $b->stay;
    $this->post(route('chalet.change', $stay), $this->terms + ['mode' => 'offer'])->assertSessionHasNoErrors();
    $this->withSession(['guest_email' => $b->customer_email])->post(route('guest.pay', $b), ['terms_id' => $stay->held()->id]);
    $p = $b->latestPayment();
    $this->travel(25)->hours();
    $this->post(route('chalet.manual'), $this->terms + ['source' => 'manual', 'name' => 'Другой гость', 'residents' => 2])->assertSessionHasNoErrors();
    $this->get($p->payment_url)->assertRedirect();
    expect($b->refresh()->isPaid())->toBeTrue()->and($stay->refresh()->currentState())->toBe('review')->and($stay->confirmed())->toBeNull();
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo('info@baikalvisa.ru') && str_contains($m->heading, 'Требуется проверка'));
});

it('rejects a stale proposal and keeps the original trip until the guest accepts the displayed version', function () {
    $tour = Excursion::factory()->create(['allows_stay' => true]);
    $this->post(route('bookings.store'), bookingPayload($tour, $this->arrival) + ['request_stay' => 1, 'arrival' => $this->arrival, 'departure' => $this->departure, 'residents' => 2]);
    $b = Booking::firstOrFail();
    $stay = $b->stay;
    $newDate = today()->addDays(17)->toDateString();
    $offer = [...$this->terms, 'arrival' => $newDate, 'departure' => today()->addDays(19)->toDateString(), 'trip_date' => $newDate, 'mode' => 'offer'];
    $this->post(route('chalet.change', $stay), $offer)->assertSessionHasNoErrors();
    $originalOffer = $stay->held()->id;
    $this->post(route('chalet.change', $stay), [...$offer, 'price' => '8900'])->assertSessionHasNoErrors();
    $this->withSession(['guest_email' => $b->customer_email])->post(route('guest.decide', $stay), ['decision' => 'accept', 'terms_id' => $originalOffer])->assertSessionHasErrors('stay');
    expect($b->refresh()->excursion_date->toDateString())->toBe($this->arrival);
    $this->post(route('guest.decide', $stay), ['decision' => 'excursion', 'terms_id' => $stay->held()->id])->assertSessionHasNoErrors();
    expect($stay->refresh()->state)->toBe('excursion_only')->and($stay->held())->toBeNull();
    $this->post(route('guest.pay', $b))->assertSessionHasNoErrors();
    expect($b->latestPayment()->terms_id)->toBeNull();
});

it('requires a short local deadline for imminent offers and allows retry after it ends', function () {
    $this->travelTo(Carbon::parse('2027-02-01 05:00:00', 'UTC'));
    $tour = Excursion::factory()->create(['allows_stay' => true]);
    $arrival = '2027-02-01';
    $departure = '2027-02-03';
    $this->post(route('bookings.store'), bookingPayload($tour, $arrival) + ['request_stay' => 1, 'arrival' => $arrival, 'departure' => $departure, 'residents' => 2])->assertSessionHasNoErrors();
    $b = Booking::firstOrFail();
    $stay = $b->stay;
    $form = [...$this->terms, 'arrival' => $arrival, 'departure' => $departure, 'mode' => 'offer'];
    $this->post(route('chalet.change', $stay), $form)->assertSessionHasErrors('stay');
    $this->post(route('chalet.change', $stay), $form + ['deadline' => '2027-02-01T15:00'])->assertSessionHasNoErrors();
    expect($stay->held()->expires_at->hour)->toBe(7);
    $this->travel(2)->hours();
    $this->withSession(['guest_email' => $b->customer_email])->post(route('guest.decide', $stay), ['decision' => 'retry'])->assertSessionHasNoErrors();
    expect($stay->refresh()->state)->toBe('requested');
    $this->post(route('chalet.change', $stay), ['mode' => 'unavailable'])->assertSessionHasNoErrors();
    $this->get(route('bookings.show', $b))->assertSee('Нет свободных номеров')->assertSee('Оставить экскурсию без проживания');
});

it('suggests the later equidistant stay first and does not include occupied rooms', function () {
    $tour = Excursion::factory()->create(['allows_stay' => true]);
    $this->post(route('bookings.store'), bookingPayload($tour, $this->arrival) + ['request_stay' => 1, 'arrival' => $this->arrival, 'departure' => $this->departure, 'residents' => 3]);
    $stay = Booking::firstOrFail()->stay;
    $this->post(route('chalet.manual'), $this->terms + ['source' => 'maintenance', 'name' => 'Ремонт', 'residents' => 1])->assertSessionHasNoErrors();
    $options = app(RoomAvailability::class)->nearest($stay);
    expect($options[0]['arrival'])->toBe($this->departure)
        ->and($options[1]['arrival'])->toBe(today('Asia/Irkutsk')->addDays(6)->toDateString());
});

it('guards combined capacity and sends the corrected reservation to the updated contact', function () {
    $manual = $this->terms + ['source' => 'manual', 'name' => 'Анна', 'residents' => 4];
    $this->post(route('chalet.manual'), $manual)->assertSessionHasNoErrors();
    $stay = Stay::firstOrFail();
    $this->post(route('chalet.room', $this->rooms[0]), ['name' => '101', 'capacity' => 1])->assertSessionHasErrors('capacity');
    $this->post(route('chalet.change', $stay), ['mode' => 'contact', 'name' => 'Анна', 'email' => 'correct@example.test'])->assertSessionHasNoErrors();
    Mail::assertQueued(ReservationNotice::class, fn ($m) => $m->hasTo('correct@example.test') && $m->link === route('guest.stay', $stay));
    $this->withSession(['guest_email' => 'correct@example.test'])->get(route('guest.bookings'))->assertSee(route('guest.stay', $stay));
});

it('separates the calendar, inventory and repair tasks', function () {
    $page = 'filament.admin.pages.chalet-calendar';
    $this->get(route($page))->assertOk()->assertSee('Занятость номеров')->assertDontSee('name="residents"', false);
    $this->get(route($page, ['tab' => 'rooms']))->assertOk()->assertSee('Добавить номер')->assertDontSee('name="source"', false);
    $this->get(route($page, ['tab' => 'manual']))->assertOk()->assertSee('Имя и фамилия')->assertSee('Число гостей');
    $this->get(route($page, ['tab' => 'manual', 'kind' => 'maintenance']))->assertOk()->assertSee('Закрыть на ремонт')->assertDontSee('Имя и фамилия');
});

it('shows occupied nights across months and leaves the departure day free', function () {
    $page = 'filament.admin.pages.chalet-calendar';
    $this->travelTo(Carbon::parse('2028-01-28 12:00:00', 'Asia/Irkutsk'));
    $this->post(route('chalet.manual'), [
        ...$this->terms, 'source' => 'manual', 'name' => 'Анна', 'residents' => 2,
        'arrival' => '2028-01-31', 'departure' => '2028-02-02',
    ])->assertSessionHasNoErrors();

    $this->get(route($page, ['week' => '2028-01-31']))
        ->assertOk()
        ->assertSee('Январь 2028')
        ->assertSee('Бронь · Анна · 101 · 2028-01-31');

    $this->get(route($page, ['month' => 2, 'year' => 2028]))
        ->assertOk()
        ->assertSee('Февраль 2028')
        ->assertSee('datetime="2028-02-29"', false)
        ->assertSee('Бронь · Анна · 101 · 2028-02-01')
        ->assertDontSee('Бронь · Анна · 101 · 2028-02-02')
        ->assertSee('Добавить бронь · 101 · 2028-02-02')
        ->assertDontSee('datetime="2028-03-01"', false);
});
