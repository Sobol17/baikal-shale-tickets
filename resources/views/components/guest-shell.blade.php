@props(['title', 'active' => 'bookings', 'integrated' => false])
<x-layouts.app :title="$title" robots="noindex,nofollow">
    <div class="app-container account-page">
        @unless($integrated)
            <h1 class="account-title">{{ $title }}</h1>
        @endunless
        <div @class(['account-layout', 'account-sheet' => $integrated])>
            <aside class="account-menu">
                <p class="account-email">{{ session('guest_email') }}</p>
                <nav aria-label="Разделы кабинета">
                    @foreach (['profile' => ['Мой профиль', route('guest.profile')], 'bookings' => ['Предстоящие брони', route('guest.bookings')], 'archive' => ['История бронирований', route('guest.bookings', ['archive'=>1])]] as $key => [$label, $url])
                        <a href="{{ $url }}" @if($active === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <form method="post" action="{{ route('guest.logout') }}">@csrf
                    <button class="account-exit" aria-label="Выйти из кабинета"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 4H4v16h6m-1-8h11m-4-4 4 4-4 4"/></svg><span>Выйти из кабинета</span></button>
                </form>
            </aside>
            <div class="account-content">
                @if($integrated)
                    <header class="sheet-header">
                        @if ($active !== 'profile')
                            <a class="sheet-back" href="{{ route('guest.bookings', $active === 'archive' ? ['archive' => 1] : []) }}">
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                                {{ $active === 'archive' ? 'История бронирований' : 'Предстоящие брони' }}
                            </a>
                        @endif
                        <div class="sheet-heading">
                            <h1 class="account-title">{{ $title }}</h1>
                            {{ $status ?? '' }}
                        </div>
                    </header>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
