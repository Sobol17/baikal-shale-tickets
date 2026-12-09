@php
    $startsOn = $excursion->booking_starts_on?->startOfDay();
    $endsOn = $excursion->booking_ends_on?->startOfDay();
    $localToday = today('Asia/Irkutsk')->toDateString();
    $canBook = $startsOn !== null && $endsOn !== null && $endsOn->toDateString() >= $localToday && ! $endsOn->isBefore($startsOn);
    $initialDate = old('excursion_date', max($localToday, $startsOn?->toDateString()));
    $minDate = max($localToday, $startsOn?->toDateString());
    $maxDate = $excursion->booking_ends_on?->toDateString();
@endphp

@if (! $canBook)
    <div class="alert alert--status">
        Бронирование этой экскурсии сейчас недоступно.
    </div>
    @isset($detailsUrl)
        <a href="{{ $detailsUrl }}" class="button button--ghost">Подробнее</a>
    @endisset
@else
<form
    class="purchase-form"
    method="GET"
    action="{{ route('bookings.create') }}"
    x-data="excursionPurchaseForm({
        adultPriceCents: {{ $excursion->adult_price_cents }},
        childPriceCents: {{ $excursion->child_price_cents }},
        initialDate: @js($initialDate),
        minDate: @js($minDate),
        maxDate: @js($maxDate),
    })"
    x-on:click.outside="closeCalendar()"
>
    <input type="hidden" name="excursion_id" value="{{ $excursion->id }}">
    <input type="hidden" name="excursion_date" value="{{ $initialDate }}" x-model="date">

    <div class="form-field purchase-date">
        @isset($detailsUrl)
            <button class="card-date" type="button" aria-haspopup="dialog"
                x-bind:aria-label="'Дата экскурсии, ' + formattedDate" x-on:click="toggleCalendar()">
                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/>
                </svg>
                <span class="card-date__long" x-text="compactDate"></span>
                <span class="card-date__short" x-text="formattedDate"></span>
                <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </button>
            <dialog class="card-calendar" x-ref="calendar" aria-label="Дата экскурсии"
                x-on:click.self="closeCalendar()">
                <div class="card-calendar__content">
                    <div class="card-calendar__title">
                        <strong>Дата экскурсии</strong>
                        <button type="button" class="dialog-close" aria-label="Закрыть календарь" x-on:click="closeCalendar()">
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                <path d="m6 6 12 12m0-12L6 18"/>
                            </svg>
                        </button>
                    </div>
                    @include('excursions.partials.calendar')
                </div>
            </dialog>
        @else
            <span class="form-label">Дата экскурсии</span>
            <button class="form-control purchase-date__button" type="button" x-on:click="toggleCalendar()"
                x-bind:aria-expanded="calendarOpen.toString()">
                <span x-text="formattedDate"></span>
            </button>
            <div class="calendar-popover" x-cloak x-show="calendarOpen" x-transition.opacity>
                @include('excursions.partials.calendar')
            </div>
        @endisset
    </div>

    @if ($showPrepaymentDetails ?? false)
        <div class="purchase-form__prices">
            <span>Полная стоимость взрослого билета: {{ number_format($excursion->adult_price_cents / 100, 0, ',', ' ') }} ₽</span>
            <span>Полная стоимость детского билета: {{ number_format($excursion->child_price_cents / 100, 0, ',', ' ') }} ₽</span>
        </div>

        <p class="purchase-form__prepayment">
            На сайте оплачивается предоплата 10%. Оставшиеся 90% нужно оплатить лично перед началом экскурсии.
        </p>
    @endif

    <div class="purchase-actions">
        <button class="button button--primary" type="submit">Забронировать</button>
        @isset($detailsUrl)
            <a href="{{ $detailsUrl }}" class="button button--ghost">Подробнее</a>
        @endisset
    </div>
</form>
@endif
