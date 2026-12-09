<x-layouts.app title="Вход в кабинет" robots="noindex,nofollow">
    <section class="app-container page-section">
        <div class="guest-login panel">
            <img src="{{ asset('images/baikal-shalet.webp') }}" alt="Байкал Шале в Листвянке">
            <div class="content-panel">
                <p class="kicker">Кабинет гостя</p>
                @if (session('guest_challenge'))
                    <h1>Введите код из письма</h1>
                    <p>{{ session('guest_challenge.email') }}</p>
                    <form method="post" action="{{ route('guest.verify') }}">@csrf<label>Одноразовый код<input
                                class="form-control" name="code" inputmode="numeric" autocomplete="one-time-code"
                                pattern="[0-9]{6}" maxlength="6" required></label><button
                            class="button button--primary">Войти</button></form>
                    <details>
                        <summary>Изменить почту или запросить новый код</summary>
                    @else
                        <h1>Вход по почте</h1>
                        <p>Введите почту, указанную при бронировании.</p>
                @endif
                <form method="post" action="{{ route('guest.code') }}">@csrf<label>Электронная почта<input
                            class="form-control" type="email" autocomplete="email" name="email"
                            value="{{ old('email', session('guest_challenge.email')) }}" required></label><button
                        class="button button--primary">Получить код</button></form>
                @if (session('guest_challenge'))
                    </details>
                @endif
                @include('guest.feedback')
            </div>
        </div>
    </section>
</x-layouts.app>
