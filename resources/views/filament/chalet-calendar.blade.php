<x-filament-panels::page>
    <style>
        .chalet {
            display: grid;
            gap: 1.1rem
        }

        .chalet a {
            color: #956516;
            text-decoration: underline
        }

        .chalet form,
        .chalet section,
        .chalet details {
            padding: 1rem;
            border: 1px solid #aa9f843f;
            border-radius: .6rem
        }

        .chalet input:not([type=checkbox]),
        .chalet select {
            padding: .45rem;
            border: 1px solid #998c78;
            border-radius: .35rem
        }

        .chalet label {
            display: inline-grid;
            margin: .35rem .55rem .35rem 0;
            gap: .25rem;
            font-size: .9rem
        }

        .chalet fieldset label {
            display: inline-block
        }

        .chalet button {
            background: #624827;
            color: white;
            border-radius: .35rem;
            padding: .45rem .75rem;
            margin: .4rem
        }

        .chalet h2,
        .chalet summary,
        .chalet h3 {
            font-weight: 650
        }

        .chalet table {
            width: 100%;
            min-width: 720px;
            border-collapse: collapse
        }

        .chalet td,
        .chalet th {
            border: 1px solid #94887366;
            padding: .5rem
        }

        .chalet .hold,
        .chalet .booked {
            display: block;
            border-radius: .25rem;
            padding: .25rem;
            color: #342b22
        }

        .hold {
            background: #f3dfb5
        }

        .booked {
            background: #cce2d4
        }

        .chalet summary {
            cursor: pointer
        }
    </style>
    <div class="chalet">
        @include('guest.feedback')
        <form method="get"><a href="?week={{ $first->copy()->subWeek()->toDateString() }}">← Неделя</a>
            <label>Неделя с<input type="date" name="week"
                    value="{{ $days->first() }}"></label><button>Показать</button>
            <a href="?week={{ $first->copy()->addWeek()->toDateString() }}">Неделя →</a>
        </form>
        <div style="overflow:auto">
            <table>
                <caption>Занятость номеров · ночь с указанной даты</caption>
                <thead>
                    <tr>
                        <th>Номер</th>
                        @foreach ($days as $day)
                            <th>{{ substr($day, 8) }}.{{ substr($day, 5, 2) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <th>{{ $room->name }} · {{ $room->capacity }} мест</th>
                            @foreach ($days as $day)
                                <td>
                                    @forelse($occupied->filter(fn($term)=>$term->arrival <= $day && $term->departure > $day && $term->rooms->contains($room)) as $term)
                                        <a class="{{ $term->status === 'held' ? 'hold' : 'booked' }}"
                                            href="?week={{ $days->first() }}&stay={{ $term->stay_id }}#selected">{{ $term->status === 'held' ? 'Резерв' : ($term->stay->source === 'maintenance' ? 'Закрыт' : 'Бронь') }}
                                            · {{ $term->stay->name }}</a>
                                    @empty<a aria-label="Добавить бронь {{ $room->name }} {{ $day }}"
                                            href="?week={{ $days->first() }}&arrival={{ $day }}&room={{ $room->id }}#manual">＋</a>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <section>
            <h2>Заявки с сайта</h2>
            @forelse($requests as $item)
                <p><a href="?week={{ $item->arrival }}&stay={{ $item->id }}#selected">{{ $item->name }} ·
                        {{ $item->arrival }} — {{ $item->departure }} · {{ $item->residents }} чел. ·
                    {{ $item->label() }}</a></p>@empty<p>Новых заявок нет.</p>
            @endforelse
        </section>
        @if ($selected)
            <section id="selected">
                <h2>{{ $selected->name }} · {{ $selected->label() }}</h2>
                <p>{{ $selected->booking?->excursion->title }} · {{ $selected->email }} · {{ $selected->phone }} ·
                    {{ $selected->residents }} чел.</p>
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
                        <p><a
                                href="?stay={{ $selected->id }}&week={{ $option['arrival'] }}&arrival={{ $option['arrival'] }}&departure={{ $option['departure'] }}#selected">{{ $option['arrival'] }}
                                — {{ $option['departure'] }}</a> ·
                            {{ $option['available']->pluck('name')->join(', ') }}</p>
                    @endforeach
                @endif
                @if (!in_array($selected->state, ['cancelled', 'excursion_only']))
                    <form method="post" action="{{ route('chalet.change', $selected) }}">@csrf
                        @include('filament.chalet-terms', ['stay' => $selected])
                        @if ($selected->booking)
                            <label>Дата экскурсии<input type="date" name="trip_date"
                                    value="{{ $selected->booking->excursion_date->toDateString() }}" required></label>
                        @endif
                        <label>Резерв до (Иркутск)<input type="datetime-local" name="deadline"></label>
                        @if (!$selected->email)
                            <label><input type="checkbox" name="consent" value="1"> Изменения согласованы с
                                гостем</label>
                        @endif
                        <button name="mode" value="offer">Сохранить условия</button>
                    </form>
                    <form method="post" action="{{ route('chalet.change', $selected) }}">@csrf
                        @if (!$selected->confirmed())
                            <button name="mode" value="unavailable">Сообщить, что мест нет</button>
                        @endif
                        <button name="mode" value="cancel-stay">Отменить проживание</button>
                    </form>
                    <details>
                        <summary>Исправить контакты</summary>
                        <form method="post" action="{{ route('chalet.change', $selected) }}">@csrf
                            <label>ФИО<input name="name" required
                                    value="{{ $selected->name }}"></label><label>Телефон<input name="phone"
                                    value="{{ $selected->phone }}"></label><label>Почта<input name="email"
                                    type="email" value="{{ $selected->email }}"></label><button name="mode"
                                value="contact">Сохранить</button>
                        </form>
                    </details>
                @endif
            </section>
        @endif
        <details>
            <summary>Все записи календаря</summary>
            @foreach ($register as $entry)
                <p><a href="?stay={{ $entry->id }}&week={{ $entry->arrival }}#selected">{{ $entry->name }} ·
                        {{ $entry->arrival }} — {{ $entry->departure }} · {{ $entry->label() }}</a></p>
            @endforeach {{ $register->links() }}
        </details>
        <details id="manual" @if (request('room')) open @endif>
            <summary>Ручная бронь или закрытие на ремонт</summary>
            <form method="post" action="{{ route('chalet.manual') }}">@csrf
                <label>Тип<select name="source">
                        <option value="manual">Ручная бронь</option>
                        <option value="maintenance">Ремонт</option>
                    </select></label>
                <label>Гость или причина закрытия<input required name="name"></label><label>Число гостей<input
                        required name="residents" type="number" min="1" value="1"></label>
                <label>Телефон<input type="tel" name="phone"></label><label>Почта<input type="email"
                        name="email"></label><label>Комментарий<input name="comment"></label>
                @include('filament.chalet-terms')<button>Создать бронь</button>
            </form>
        </details>
        <details @if ($rooms->isEmpty()) open @endif>
            <summary>Номерной фонд</summary>
            @foreach ($rooms->concat([null]) as $room)
                <form method="post" action="{{ route('chalet.room', $room ? ['room' => $room] : []) }}">@csrf
                    <label>Название номера<input required name="name"
                            value="{{ $room?->name }}"></label><label>Вместимость<input required min="1"
                            type="number" name="capacity"
                            value="{{ $room?->capacity }}"></label><button>{{ $room ? 'Сохранить' : 'Добавить номер' }}</button>
                </form>
            @endforeach
        </details>
    </div>
</x-filament-panels::page>
