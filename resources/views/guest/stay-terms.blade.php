@php($state = $stay->currentState())
@php($held = $stay->held())
<section class="sheet-section stay-terms">
    <h2>{{ $stay->label() }}</h2>
    <p>Запрос номера в Шале · {{ $stay->arrival }} — {{ $stay->departure }} · Проживающих: {{ $stay->residents }}</p>
    @foreach (array_filter([$stay->confirmed(), $held]) as $terms)
        <section>
            <h3>{{ $terms->status === 'confirmed' ? 'Подтверждённые условия' : 'Предложение Шале' }}</h3>
            <p>{{ $terms->arrival }} — {{ $terms->departure }} · {{ $terms->rooms->pluck('name')->join(', ') }}</p>
            @if ($terms->trip_date)
                <p>Экскурсия {{ $terms->trip_date }}</p>
            @endif
            <p>При заселении за весь срок: {{ number_format($terms->price_cents / 100, 2, ',', ' ') }} ₽</p>
            @if ($terms->expires_at)
                <p>Резерв до {{ $terms->expires_at->timezone('Asia/Irkutsk')->format('d.m.Y H:i') }} по Иркутску.</p>
            @endif
        </section>
    @endforeach
    @if ($state === 'requested')
        <p>Спасибо за заявку! Проверим наличие номера и пришлём ответ на вашу почту.</p>
    @endif
    <form method="post" action="{{ route('guest.decide', $stay) }}">@csrf
        @if ($held)
            <input type="hidden" name="terms_id" value="{{ $held->id }}">
        @endif
        @if ($state === 'offered')
            <button class="button button--primary" name="decision" value="accept">Принять предложение</button>
        @endif
        @if ($state === 'expired')
            <button class="button" name="decision" value="retry">Повторить запрос</button>
        @endif
        @if (
            $stay->booking_id &&
                !$stay->confirmed() &&
                in_array($state, ['requested', 'offered', 'payable', 'unavailable', 'expired', 'review']))
            @if (!$stay->booking->excursion->canBookOn($stay->original_trip_date))
                <label>Исходная дата недоступна. Выберите другую дату экскурсии<input type="date" name="date"
                        min="{{ max(today('Asia/Irkutsk')->toDateString(), $stay->booking->excursion->booking_starts_on?->toDateString()) }}"
                        max="{{ $stay->booking->excursion->booking_ends_on?->toDateString() }}"></label>
            @endif
            <button class="button" name="decision" value="excursion">Оставить экскурсию без проживания</button>
        @endif
        @if (in_array($state, ['requested', 'offered', 'unavailable', 'expired', 'payable']))
            <button class="button" name="decision"
                value="decline">{{ $stay->confirmed() ? 'Отклонить изменения' : 'Закрыть заявку' }}</button>
        @endif
    </form>
</section>
