<x-guest-shell title="Мой профиль" active="profile">
    <p class="kicker">Личный кабинет</p>
    <h1 class="account-title">Мой профиль</h1>
    <form class="account-card profile-form" method="post" action="{{ route('guest.profile.update') }}">
        @csrf
        <h2>Контактные данные</h2>
        <p>Здесь можно обновить имя и контактный телефон.</p>
        <label>Имя и фамилия<input class="form-control" name="name" autocomplete="name" value="{{ old('name', $name) }}" required>
            @error('name')<small role="alert">{{ $message }}</small>@enderror
        </label>
        <label>Телефон<input class="form-control" type="tel" name="phone" autocomplete="tel" value="{{ old('phone', $phone) }}">
            @error('phone')<small role="alert">{{ $message }}</small>@enderror
        </label>
        <button class="button button--primary">Сохранить изменения</button>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    </form>
</x-guest-shell>
