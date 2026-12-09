<x-layouts.app title="Мой профиль" robots="noindex,nofollow">
    <section class="app-container page-section">
        <a href="{{ route('guest.bookings') }}">← Мои бронирования</a>
        <h1 class="section-title">Мой профиль</h1>
        <div class="guest-columns">
            <section class="guest-identity">
                <h2>{{ $name ?? 'Гость' }}</h2>
                <p>{{ session('guest_email') }}</p>
                <form method="post" action="{{ route('guest.logout') }}">@csrf<button class="button">Выйти из
                        кабинета</button></form>
            </section>
            <form class="panel content-panel" method="post" action="{{ route('guest.profile.update') }}">@csrf<h2>
                    Контактные данные</h2>
                <label>Имя и фамилия<input class="form-control" name="name" value="{{ old('name', $name) }}"
                        required></label>
                <label>Телефон<input class="form-control" type="tel" name="phone"
                        value="{{ old('phone', $phone) }}"></label>
                <button class="button button--primary">Сохранить</button>@include('guest.feedback')
            </form>
        </div>
    </section>
</x-layouts.app>
