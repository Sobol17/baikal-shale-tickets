@props(['active' => null, 'index' => false])
<aside class="account-menu">
    @unless($index)
        <p class="account-email">{{ session('guest_email') }}</p>
    @endunless
    <nav aria-label="Разделы кабинета">
        @foreach (['profile' => ['Мой профиль', route('guest.profile')], 'bookings' => ['Предстоящие брони', route('guest.bookings')], 'archive' => ['История бронирований', route('guest.bookings', ['archive'=>1])]] as $key => [$label, $url])
            @continue($index && $key === 'profile')
            <a href="{{ $url }}" @if($active === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form method="post" action="{{ route('guest.logout') }}">@csrf
        <button class="account-exit" aria-label="Выйти из кабинета"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 4H4v16h6m-1-8h11m-4-4 4 4-4 4"/></svg><span>Выйти из кабинета</span></button>
    </form>
</aside>
