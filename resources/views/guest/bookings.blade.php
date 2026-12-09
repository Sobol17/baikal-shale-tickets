<x-guest-shell :title="$archive ? 'Архив бронирований' : 'Предстоящие брони'" :active="$archive ? 'archive' : 'bookings'">
    <section>
        <p class="kicker">Мои бронирования</p>
        <h1 class="account-title">{{ $archive ? 'Архив бронирований' : 'Предстоящие брони' }}</h1>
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
            <div class="account-card empty-bookings"><h2>{{ $archive ? 'Архив пока пуст' : 'Предстоящих броней пока нет' }}</h2>
                <p>{{ $archive ? 'Здесь появятся завершённые и отменённые поездки.' : 'Выберите экскурсию по Байкалу. После оформления бронь появится здесь.' }}</p>
                @unless($archive)<a class="button button--primary" href="{{ route('home') }}">Выбрать экскурсию</a>@endunless</div>
        @endif
        {{ $bookings->links() }}
    </section>
</x-guest-shell>
