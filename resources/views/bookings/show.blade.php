<x-guest-shell :title="$booking->excursion->title" :active="$booking->isArchived() ? 'archive' : 'bookings'" integrated>
    <x-slot:status>
        <span @class(['booking-state', 'is-paid' => $booking->isPaid()])>
            {{ $booking->isPaid() ? 'Предоплата внесена' : ($booking->stay?->label() ?? $booking->status->label()) }}
        </span>
    </x-slot:status>
    @include('guest.feedback')
    <dl class="sheet-section sheet-facts">
        <div>
            <dt><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>Дата экскурсии</dt>
            <dd><time datetime="{{ $booking->excursion_date->toDateString() }}">{{ $booking->excursion_date->format('d.m.Y') }}</time></dd>
        </div>
        <div>
            <dt><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Место встречи</dt>
            <dd>{{ $booking->excursion->meeting_point }}</dd>
        </div>
        <div>
            <dt><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v2m0-18a4 4 0 0 1 0 8m2 3a6 6 0 0 1 4 6v1"/></svg>Гости</dt>
            <dd>{{ $booking->seats_count }} чел.@if($booking->child_tickets_count) <small>Взрослых {{ $booking->adult_tickets_count }}, детей {{ $booking->child_tickets_count }}</small>@endif</dd>
        </div>
        @if($booking->companions)
            <div class="trip-companions">
                <dt>Сопровождающие</dt>
                <dd><ul>@foreach($booking->companions as $companion)
                    <li>{{ $companion['last_name'] }} {{ $companion['first_name'] }}</li>
                @endforeach</ul></dd>
            </div>
        @endif
    </dl>
    <section class="sheet-section trip-payment">
        <h2>Оплата экскурсии</h2>
        @php($total = $booking->totalCents())
        <dl class="sheet-rows">
            @if($total !== null)
                <div><dt>Стоимость экскурсии</dt><dd>{{ number_format($total / 100, 2, ',', ' ') }} ₽</dd></div>
            @endif
            <div>
                <dt>{{ $booking->isPaid() ? 'Внесено онлайн' : 'Предоплата за экскурсию · 10%' }}</dt>
                <dd>{{ number_format($booking->amount_cents / 100, 2, ',', ' ') }} ₽</dd>
            </div>
            @if($total !== null)
                <div><dt>Перед экскурсией</dt><dd>{{ number_format(($total - $booking->amount_cents) / 100, 2, ',', ' ') }} ₽</dd></div>
            @endif
        </dl>
        @if($booking->canPay()) @include('guest.pay') @endif
    </section>
    @if($booking->stay) @include('guest.stay-terms', ['stay' => $booking->stay]) @endif
    <dl class="sheet-section sheet-rows trip-reference">
        <div><dt>Почта бронирования</dt><dd>{{ $booking->customer_email }}</dd></div>
        <div><dt>Номер брони</dt><dd>{{ $booking->uuid }}</dd></div>
    </dl>
</x-guest-shell>
