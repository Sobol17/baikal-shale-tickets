<x-guest-shell title="Мой профиль" active="profile" integrated>
    <form class="profile-form" method="post" action="{{ route('guest.profile.update') }}">
        @csrf
        <div class="profile-fields">
            <label>Имя и фамилия
                <input class="form-control" name="name" autocomplete="name" value="{{ old('name', $name) }}"
                    required maxlength="255" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<small role="alert" id="name-error">{{ $message }}</small>@enderror
            </label>
            <label>Телефон
                <input class="form-control" type="tel" name="phone" autocomplete="tel" value="{{ old('phone', $phone) }}"
                    maxlength="64" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')<small role="alert" id="phone-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="profile-save">
            <button class="button button--primary">Сохранить изменения</button>
            @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        </div>
    </form>
</x-guest-shell>
