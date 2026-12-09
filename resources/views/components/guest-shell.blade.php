@props(['title', 'active' => 'bookings'])
<x-layouts.app :title="$title" robots="noindex,nofollow">
    <div class="app-container account-page">
        <h1 class="account-title">{{ $title }}</h1>
        <div class="account-layout">
            <aside class="account-menu">
                <p class="account-email">{{ session('guest_email') }}</p>
                <nav aria-label="Разделы кабинета">
                    @foreach (['profile' => ['Мой профиль', route('guest.profile')], 'bookings' => ['Предстоящие брони', route('guest.bookings')], 'archive' => ['История бронирований', route('guest.bookings', ['archive'=>1])]] as $key => [$label, $url])
                        <a href="{{ $url }}" @if($active === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <form method="post" action="{{ route('guest.logout') }}">@csrf
                    <button class="account-exit"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 4H4v16h6m-1-8h11m-4-4 4 4-4 4"/></svg>Выйти из кабинета</button>
                </form>
            </aside>
            <div class="account-content">{{ $slot }}</div>
        </div>
    </div>
</x-layouts.app>
