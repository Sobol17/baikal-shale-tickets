@php
    $autoOpen = request()->routeIs('guest.login');
    $challenge = session('guest_challenge');
    $codeStep = $challenge && !request()->boolean('change');
@endphp
<dialog id="guest-login" class="access-dialog" aria-labelledby="access-title" data-login-dialog
    @if($autoOpen) open data-auto-open @endif>
    <div class="access-head">
        <span class="kicker">Байкал Шале · Кабинет гостя</span>
        <a class="dialog-close" href="{{ route('home') }}" data-close aria-label="Закрыть окно">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </a>
    </div>
    <h2 id="access-title">Вход в кабинет</h2>
    <form action="{{ route('guest.code') }}" method="post" data-email-form @if($codeStep) hidden @endif>
        @csrf
        <p>Введите почту, указанную при бронировании. Мы пришлём одноразовый код.</p>
        <label>Электронная почта<input class="form-control" type="email" name="email" required autocomplete="email" value="{{ old('email', $challenge['email'] ?? '') }}"></label>
        <button class="button button--primary">Получить код</button>
    </form>
    <form action="{{ route('guest.verify') }}" method="post" data-code-form @unless($codeStep) hidden @endunless>
        @csrf
        <input type="hidden" name="destination" value="intended">
        <p>Введите код из письма для <strong data-mail>{{ $challenge['email'] ?? '' }}</strong>.</p>
        <label>Одноразовый код<input class="form-control otp-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required></label>
        <button class="button button--primary">Войти</button>
        <a data-change-email href="{{ route('guest.login', ['change' => 1]) }}">Изменить почту или запросить код снова</a>
    </form>
    <p class="access-error" role="alert" data-error>{{ $autoOpen ? $errors->first() : '' }}</p>
</dialog>
