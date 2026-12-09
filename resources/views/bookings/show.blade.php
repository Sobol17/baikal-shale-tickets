<x-layouts.app title="Бронирование" robots="noindex,nofollow">
    <section class="app-container page-section guest-detail">
        <a href="{{ route('guest.bookings') }}">← Мои бронирования</a>
        @include('guest.feedback')
        <p class="kicker">Бронь {{ $booking->uuid }} · {{ $booking->excursion_date->format('d.m.Y') }}</p>
        <h1 class="section-title">{{ $booking->excursion->title }}</h1>
        <div class="guest-columns">
            <article class="panel content-panel">
                <h2>Ваша поездка</h2>
                <dl class="guest-facts">
                    <dt>Экскурсия</dt><dd>{{ $booking->excursion_date->format('d.m.Y') }}</dd>
                    <dt>Место встречи</dt><dd>{{ $booking->excursion->meeting_point }}</dd>
                    <dt>Гости</dt><dd>{{ $booking->seats_count }} чел. · Взрослые {{ $booking->adult_tickets_count }}, дети {{ $booking->child_tickets_count }}</dd>
                    <dt>Почта бронирования</dt><dd>{{ $booking->customer_email }}</dd>
                </dl>
                @if($booking->companions)
                    <h3>Сопровождающие</h3>
                    <ul>@foreach($booking->companions as $companion)
                        <li>{{ $companion['last_name'] }} {{ $companion['first_name'] }}</li>
                    @endforeach</ul>
                @endif
            </article>
            <article class="panel content-panel guest-cost">
                <p class="kicker">{{ $booking->isPaid() ? 'Предоплата внесена' : ($booking->stay?->label() ?? $booking->status->label()) }}</p>
                <h2>Оплата экскурсии</h2>
                <dl class="guest-facts">
                    @if($booking->totalCents() !== null)
                        <dt>Стоимость экскурсии</dt><dd>{{ number_format($booking->totalCents()/100,2,',',' ') }} ₽</dd>
                    @endif
                    <dt>{{ $booking->isPaid() ? 'Внесено онлайн' : 'Предоплата за экскурсию · 10%' }}</dt>
                    <dd>{{ number_format($booking->amount_cents/100,2,',',' ') }} ₽</dd>
                    @if($booking->totalCents() !== null)
                        <dt>Перед экскурсией</dt><dd>{{ number_format(($booking->totalCents()-$booking->amount_cents)/100,2,',',' ') }} ₽</dd>
                    @endif
                </dl>
                @if($booking->canPay()) @include('guest.pay') @endif
            </article>
        </div>
        @if($booking->stay) @include('guest.stay-terms',['stay'=>$booking->stay]) @endif
    </section>
</x-layouts.app>
