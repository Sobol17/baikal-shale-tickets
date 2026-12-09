<x-layouts.app title="Кабинет" robots="noindex,nofollow">
    <div class="app-container account-page account-index">
        <h1 class="sr-only">Кабинет</h1>
        <a class="guest-identity" href="{{ route('guest.profile') }}" aria-label="Мой профиль">
            <svg class="guest-avatar" aria-hidden="true" viewBox="0 0 48 48" fill="currentColor">
                <circle cx="24" cy="17" r="8"/><path d="M9 40a15 13 0 0 1 30 0Z"/>
            </svg>
            <span>
                <strong>{{ $name ?: 'Мой профиль' }}</strong>
                @if($phone)<span>{{ $phone }}</span>@endif
                <span>{{ session('guest_email') }}</span>
            </span>
        </a>
        <x-account-menu index />
    </div>
</x-layouts.app>
