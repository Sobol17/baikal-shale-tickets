@props(['title', 'active', 'detail' => false])
@php
    $archive = $active === 'archive';
    $backUrl = $detail ? route('guest.bookings', $archive ? ['archive' => 1] : []) : route('guest.menu');
    $backLabel = $detail ? ($archive ? 'Вернуться в историю' : 'Вернуться к бронированиям') : 'В кабинет';
@endphp
<x-layouts.app :title="$title" robots="noindex,nofollow">
    <div class="app-container account-page">
        <div class="account-layout account-sheet">
            <x-account-menu :active="$active" />
            <div class="account-content">
                <header class="sheet-header">
                    @if ($detail)
                        <a class="sheet-back" href="{{ $backUrl }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                            <span>{{ $archive ? 'История бронирований' : 'Предстоящие брони' }}</span>
                        </a>
                    @endif
                    <div class="sheet-heading">
                        <div class="account-bar">
                            <x-account-back :url="$backUrl" :label="$backLabel" />
                            <h1 class="account-title">{{ $title }}</h1>
                        </div>
                        {{ $status ?? '' }}
                    </div>
                </header>
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
