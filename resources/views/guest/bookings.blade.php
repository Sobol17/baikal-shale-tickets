<x-layouts.app title="Мои бронирования" robots="noindex,nofollow">
    <section class="app-container page-section">
        <p class="kicker">Кабинет гостя</p>
        <h1 class="section-title">Мои бронирования</h1>
        <nav class="guest-tabs"><a href="{{ route('guest.bookings') }}"
                @if (!$archive) aria-current="page" @endif>Предстоящие</a><a
                href="{{ route('guest.bookings', ['archive' => 1]) }}"
                @if ($archive) aria-current="page" @endif>Архив</a><a
                href="{{ route('guest.profile') }}">Мой профиль</a></nav>
        @foreach ($bookings as $booking)
            <article class="panel guest-trip">
                <div>
                    <p class="kicker">{{ $booking->excursion_date->format('d.m.Y') }} · {{ $booking->seats_count }} чел.
                    </p>
                    <h2>{{ $booking->excursion->title }}</h2>
                    <p>{{ $booking->stay?->label() ?? $booking->status->label() }}</p><a
                        href="{{ route('bookings.show', $booking) }}">Подробнее о брони →</a>
                    @if ($booking->canPay())
                        @include('guest.pay')
                    @endif
                </div>
                @if ($loop->first && !$archive)
                    <img src="{{ $booking->excursion->cover_image_url ?? asset('images/baikal-shalet.webp') }}"
                        alt="">
                @endif
            </article>
        @endforeach
        @foreach ($manual as $stay)
            <article class="panel content-panel">
                <h2>Проживание в Шале</h2>
                <p>{{ $stay->confirmed()?->arrival ?? $stay->arrival }} · {{ $stay->label() }}</p><a
                    href="{{ route('guest.stay', $stay) }}">Подробнее о брони →</a>
            </article>
        @endforeach
        @if ($bookings->isEmpty() && $manual->isEmpty())
            <p>В этом разделе пока нет бронирований.</p>
        @endif
        {{ $bookings->links() }}
    </section>
</x-layouts.app>
