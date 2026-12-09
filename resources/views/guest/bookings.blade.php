<x-guest-shell :title="$archive ? 'История бронирований' : 'Предстоящие брони'" :active="$archive ? 'archive' : 'bookings'">
    <section class="trip-list">
        @foreach ($bookings as $booking)
            <x-trip-card :title="$booking->excursion->title" :url="route('bookings.show', $booking)"
                :image="$booking->excursion->cover_image_url" :date="$booking->excursion_date->format('d.m.Y')"
                :guests="$booking->seats_count" :status="$booking->stay?->label() ?? $booking->status->label()"
                :total="$booking->totalCents()" :paid="$booking->isPaid() && !$booking->stay">
                @if ($booking->canPay())
                    @include('guest.pay')
                @endif
            </x-trip-card>
        @endforeach
        @foreach ($manual as $stay)
            @php($period = $stay->confirmed() ?? $stay)
            <x-trip-card title="Проживание в Шале" :url="route('guest.stay', $stay)" :image="asset('images/baikal-shalet.webp')"
                :date="implode(' — ', array_map(fn ($day) => \Illuminate\Support\Carbon::parse($day)->format('d.m.Y'), [$period->arrival, $period->departure]))"
                :guests="$stay->residents" :total="$period->price_cents ?? null" :status="$stay->label()" />
        @endforeach
        @if ($bookings->isEmpty() && $manual->isEmpty())
            <div class="empty-bookings">
                <h2>{{ $archive ? 'История бронирований пока пуста' : 'Предстоящих броней пока нет' }}</h2>
                <p>{{ $archive ? 'Здесь появятся завершённые и отменённые поездки.' : 'Выберите экскурсию по Байкалу. После оформления бронь появится здесь.' }}</p>
                @unless($archive)
                    <a class="button button--primary" href="{{ route('home') }}">Выбрать экскурсию</a>
                @endunless
            </div>
        @endif
        {{ $bookings->links() }}
    </section>
</x-guest-shell>
