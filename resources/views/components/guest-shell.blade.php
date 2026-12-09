@props(['title', 'active' => 'bookings', 'integrated' => false])
<x-layouts.app :title="$title" robots="noindex,nofollow">
    <div class="app-container account-page">
        @unless($integrated)
            <header class="account-bar">
                <x-account-back :url="route('guest.menu')" label="Назад в кабинет" />
                <h1 class="account-title">{{ $title }}</h1>
            </header>
        @endunless
        <div @class(['account-layout', 'account-sheet' => $integrated])>
            <x-account-menu :active="$active" />
            <div class="account-content">
                @if($integrated)
                    <header class="sheet-header">
                        @if ($active !== 'profile')
                            <a class="sheet-back" href="{{ route('guest.bookings', $active === 'archive' ? ['archive' => 1] : []) }}">
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                                <span>{{ $active === 'archive' ? 'История бронирований' : 'Предстоящие брони' }}</span>
                            </a>
                        @endif
                        <div class="sheet-heading">
                            <div class="account-bar">
                                @if ($active === 'profile')
                                    <x-account-back :url="route('guest.menu')" label="Назад в кабинет" />
                                @else
                                    <x-account-back :url="route('guest.bookings', $active === 'archive' ? ['archive' => 1] : [])"
                                        :label="$active === 'archive' ? 'Назад в историю бронирований' : 'Назад к предстоящим броням'" />
                                @endif
                                <h1 class="account-title">{{ $title }}</h1>
                            </div>
                            {{ $status ?? '' }}
                        </div>
                    </header>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
