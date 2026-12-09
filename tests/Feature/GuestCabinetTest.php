<?php

use App\Modules\Bookings\Models\Booking;
use Illuminate\Support\Facades\Mail;

it('opens the intended booking after email verification and rejects other guests', function () {
    $b = Booking::factory()->create(['customer_email' => 'Guest@Example.test']);
    $this->get(route('bookings.show', $b))->assertRedirect(route('guest.login'));
    $this->post(route('guest.code'), ['email' => 'guest@example.test'])->assertSessionHasNoErrors();
    $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    preg_match('/\b\d{6}\b/', $mail->getTextBody(), $matches);
    expect($mail->getHtmlBody())->toContain('>'.$matches[0].'</strong>', '10 минут')
        ->and($mail->getTextBody())->toContain('10 минут');
    $this->post(route('guest.verify'), ['code' => $matches[0]])->assertRedirect(route('bookings.show', $b));
    $this->get(route('bookings.show', $b))->assertOk()->assertSee($b->uuid);
    $this->get(route('guest.bookings'))->assertOk()->assertSee($b->excursion->title);
    $this->get(route('guest.profile'))->assertOk()->assertSee('guest@example.test');
    $this->post(route('guest.profile.update'), ['name' => 'Анна', 'phone' => '123'])->assertSessionHasNoErrors();
    $this->get(route('guest.profile'))->assertSee('Анна');
    $this->post(route('guest.logout'));
    $this->post(route('guest.verify'), ['code' => $matches[0]])->assertSessionHasErrors('code');
    $this->withSession(['guest_email' => 'other@example.test'])->get(route('bookings.show', $b))->assertNotFound();
    $this->post(route('guest.pay', $b))->assertNotFound();
    $this->post(route('chalet.room'), ['name' => '1', 'capacity' => 2])->assertForbidden();
});

it('opens sign-in over the catalogue and takes the profile icon flow to the profile', function () {
    $this->get(route('guest.login'))->assertOk()->assertSee('data-auto-open', false)->assertSee('data-email-form', false);
    $this->get(route('home'))->assertOk()->assertSee('data-open-login', false)->assertDontSee('open data-auto-open', false);
    $email = 'profile@example.test';
    $this->postJson(route('guest.code'), ['email' => $email])->assertOk()->assertJsonPath('email', $email);
    $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    preg_match('/\b\d{6}\b/', $mail->getTextBody(), $match);
    $this->postJson(route('guest.verify'), ['code' => 'invalid'])->assertUnprocessable();
    $this->postJson(route('guest.verify'), ['code' => $match[0], 'destination' => 'profile'])
        ->assertOk()->assertJsonPath('next', route('guest.profile'));
    $this->get(route('guest.profile'))->assertSee('Разделы кабинета')->assertSee('Выйти из кабинета')->assertDontSee('data-login-dialog', false);
});

it('uses one account sheet for profile, empty upcoming bookings and history', function () {
    $booking = Booking::factory()->create(['excursion_date' => today()->subWeek()]);
    $this->withSession(['guest_email' => $booking->customer_email]);
    $this->get(route('guest.profile'))->assertOk()
        ->assertDontSee('contact-panel')
        ->assertSeeInOrder(['class="account-menu"', 'class="account-content"', '<h1 class="account-title">Мой профиль</h1>', 'class="profile-form"'], false)
        ->assertDontSee('Личный кабинет');
    $this->get(route('guest.bookings'))->assertOk()
        ->assertDontSee('contact-panel')
        ->assertSeeInOrder(['class="account-layout account-sheet"', 'class="account-menu"', 'class="account-content"', '<h1 class="account-title">Предстоящие брони</h1>', 'class="empty-bookings"'], false)
        ->assertSee('Выбрать экскурсию')->assertDontSee('class="sheet-back"', false);
    $this->get(route('guest.bookings', ['archive' => 1]))->assertOk()
        ->assertDontSee('contact-panel')
        ->assertSeeInOrder(['class="account-layout account-sheet"', 'class="account-menu"', 'class="account-content"', '<h1 class="account-title">История бронирований</h1>', 'class="trip-card"'], false)
        ->assertDontSee('class="sheet-back"', false)
        ->assertSee($booking->excursion->title)->assertSee(route('bookings.show', $booking))
        ->assertDontSee('class="kicker"', false);
});

it('returns from a unified trip summary to the matching list', function (int $days, string $status, bool $archive) {
    $booking = Booking::factory()->create(['excursion_date' => today('Asia/Irkutsk')->addDays($days), 'status' => $status]);
    $url = route('guest.bookings', $archive ? ['archive' => 1] : []);
    $response = $this->withSession(['guest_email' => $booking->customer_email])->get(route('bookings.show', $booking))
        ->assertOk()
        ->assertSeeInOrder(['class="account-content"', 'class="sheet-back" href="'.$url.'"', '<h1', 'Дата экскурсии', 'Оплата экскурсии', $booking->uuid], false)
        ->assertDontSee('guest-columns')
        ->assertDontSee('contact-panel');

    expect($response->getContent())->toMatch('~href="'.preg_quote($url, '~').'"\s+aria-current="page"~');
})->with([[-1, 'paid', true], [1, 'cancelled', true], [0, 'pending_payment', false]]);

it('opens the mobile account menu after sign-in and links each section back to it', function () {
    $menu = route('guest.menu');
    $this->get($menu)->assertRedirect(route('guest.login'));
    $this->postJson(route('guest.code'), ['email' => 'mobile@example.test'])->assertOk();
    $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    preg_match('/\b\d{6}\b/', $mail->getTextBody(), $match);
    $this->postJson(route('guest.verify'), ['code' => $match[0], 'destination' => 'menu'])
        ->assertOk()->assertJsonPath('next', $menu);

    $page = $this->get($menu)->assertOk()
        ->assertDontSee('contact-panel')->assertSee('mobile@example.test')->assertSee('Выйти из кабинета')
        ->assertSee('class="guest-identity" href="'.route('guest.profile').'"', false);
    $this->post(route('guest.profile.update'), ['name' => 'Анна Петрова', 'phone' => '+7 900 000-00-00'])->assertSessionHasNoErrors();
    $this->get($menu)->assertSee('Анна Петрова')->assertSee('+7 900 000-00-00');
    foreach ([route('guest.profile'), route('guest.bookings'), route('guest.bookings', ['archive' => 1])] as $url) {
        $page->assertSee('href="'.$url.'"', false);
        $this->get($url)->assertOk()->assertSee('class="account-back" href="'.$menu.'"', false);
    }
});
