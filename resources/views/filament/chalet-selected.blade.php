<section class="desk-panel" id="selected">
    <h2>{{ $selected->name }} · {{ $selected->label() }}</h2>
    <p>{{ collect([$selected->booking?->excursion->title, $selected->email, $selected->phone, $selected->residents.' чел.'])->filter()->join(' · ') }}</p>
    <p>{{ $selected->comment }}</p>
    <p>Запрошено {{ $selected->arrival }} — {{ $selected->departure }}</p>
    @foreach (array_filter([$selected->confirmed(), $selected->held()]) as $term)
        <p>{{ $term->status === 'held' ? 'В резерве' : 'Подтверждено' }} · {{ $term->arrival }} —
            {{ $term->departure }} · {{ $term->rooms->pluck('name')->join(', ') }} ·
            {{ number_format($term->price_cents / 100, 2, ',', ' ') }} ₽</p>
    @endforeach
    @if ($suggestions)
        <h3>Ближайшие свободные даты</h3>
        @foreach ($suggestions as $option)
            <p><x-filament::link :href="$calendarUrl(['stay' => $selected->id, 'arrival' => $option['arrival'], 'departure' => $option['departure']]).'#selected'">
                    {{ $option['arrival'] }} — {{ $option['departure'] }}
                </x-filament::link> ·
                {{ $option['available']->pluck('name')->join(', ') }}</p>
        @endforeach
    @endif
    @if (!in_array($selected->state, ['cancelled', 'excursion_only']))
        <form class="desk-form" method="post" action="{{ route('chalet.change', $selected) }}">@csrf
            <h3>Условия проживания</h3>
        @include('filament.chalet-terms', ['stay' => $selected])
            @if ($selected->booking)
                <label>Дата экскурсии<input type="date" name="trip_date"
                        value="{{ old('trip_date', $selected->booking->excursion_date->toDateString()) }}" required></label>
            @endif
            <label>Резерв до (Иркутск)<input type="datetime-local" name="deadline" value="{{ old('deadline') }}"></label>
            @if (!$selected->email)
                <label><input type="checkbox" name="consent" value="1"> Изменения согласованы с
                    гостем</label>
            @endif
            <div class="desk-actions"><x-filament::button type="submit" name="mode" value="offer">Сохранить условия</x-filament::button></div>
        </form>
        <form class="desk-form" method="post" action="{{ route('chalet.change', $selected) }}">@csrf
            <div class="desk-actions">
                @if (!$selected->confirmed())
                    <x-filament::button type="submit" name="mode" value="unavailable" color="gray">Сообщить, что мест нет</x-filament::button>
                @endif
                <x-filament::button type="submit" name="mode" value="cancel-stay" color="danger" outlined
                    onclick="return confirm('Отменить это проживание?')">Отменить проживание</x-filament::button>
            </div>
        </form>
        <details @if(old('mode') === 'contact') open @endif>
            <summary>Исправить контакты</summary>
            <form class="desk-form" method="post" action="{{ route('chalet.change', $selected) }}">@csrf
                <label>ФИО<input name="name" required
                        value="{{ old('name', $selected->name) }}"></label><label>Телефон<input name="phone"
                        value="{{ old('phone', $selected->phone) }}"></label><label>Почта<input name="email"
                        type="email" value="{{ old('email', $selected->email) }}"></label>
                <div class="desk-actions"><x-filament::button type="submit" name="mode" value="contact">Сохранить</x-filament::button></div>
            </form>
        </details>
    @endif
</section>
