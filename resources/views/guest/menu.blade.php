<x-layouts.app title="Кабинет" robots="noindex,nofollow">
    <div class="app-container account-page account-index">
        <header class="account-bar">
            <x-account-back :url="route('home')" label="Назад к экскурсиям" />
            <h1 class="account-title">Кабинет</h1>
        </header>
        <x-account-menu />
    </div>
</x-layouts.app>
