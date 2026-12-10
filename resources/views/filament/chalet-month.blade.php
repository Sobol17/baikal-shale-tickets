@php
    $previousMonth = $month->subMonth();
    $nextMonth = $month->addMonth();
    $monthLabel = Str::ucfirst($month->locale('ru')->isoFormat('MMMM YYYY'));
    $states = [
        'confirmed' => ['Бронь', 'heroicon-m-check'],
        'held' => ['Резерв', 'heroicon-m-clock'],
        'maintenance' => ['Ремонт', 'heroicon-m-wrench'],
    ];
@endphp
<section class="chalet-calendar" aria-labelledby="chalet-occupancy-title">
    <div class="chalet-calendar__toolbar">
        <h2 id="chalet-occupancy-title">Занятость номеров</h2>
        <nav class="chalet-calendar__period" aria-label="Месяц календаря">
            <x-filament::button tag="a" color="gray" icon="heroicon-m-chevron-left" label-sr-only
                :disabled="$previousMonth->year < 1"
                :href="$previousMonth->year < 1 ? null : $calendarUrl(['month' => $previousMonth->month, 'year' => $previousMonth->year])">
                Предыдущий месяц
            </x-filament::button>
            <x-filament::dropdown placement="bottom" :shift="true">
                <x-slot name="trigger">
                    <x-filament::button color="gray" icon="heroicon-m-chevron-down" icon-position="after"
                        aria-label="Выбрать месяц. {{ $monthLabel }}">
                        {{ $monthLabel }}
                    </x-filament::button>
                </x-slot>

                <form class="chalet-month-picker" action="{{ $calendarUrl() }}" method="get">
                    <label for="chalet-month">Месяц</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="chalet-month" name="month">
                            @foreach (range(1, 12) as $number)
                                <option value="{{ $number }}" @selected($month->month === $number)>
                                    {{ Str::ucfirst($month->setMonth($number)->locale('ru')->isoFormat('MMMM')) }}
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    <label for="chalet-year">Год</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="chalet-year" type="number" name="year" min="1" max="9999"
                            required :value="$month->year" />
                    </x-filament::input.wrapper>
                    <x-filament::button type="submit">Перейти</x-filament::button>
                </form>
            </x-filament::dropdown>
            <x-filament::button tag="a" color="gray" icon="heroicon-m-chevron-right" label-sr-only
                :disabled="$nextMonth->year > 9999"
                :href="$nextMonth->year > 9999 ? null : $calendarUrl(['month' => $nextMonth->month, 'year' => $nextMonth->year])">
                Следующий месяц
            </x-filament::button>
        </nav>
        @unless ($month->isSameMonth($today))
            <x-filament::link class="chalet-calendar__today" :href="$calendarUrl(['month' => $today->month, 'year' => $today->year])" color="gray">
                К текущему месяцу
            </x-filament::link>
        @endunless
    </div>
    @if ($rooms->isEmpty())
        <div class="chalet-calendar__empty">
            <x-filament::icon icon="heroicon-o-calendar-days" />
            <strong>Номеров пока нет</strong>
            <p>Добавьте номер, чтобы отмечать брони, резервы и ремонт.</p>
            <x-filament::button tag="a" icon="heroicon-m-plus" :href="$calendarUrl(['tab' => 'rooms'])">
                Добавить первый номер
            </x-filament::button>
        </div>
    @else
        <ul class="chalet-calendar__legend" aria-label="Обозначения">
            @foreach ($states as $state => [$label, $icon])
                <li class="chalet-state chalet-state--{{ $state }}"><x-filament::icon :icon="$icon" />{{ $label }}</li>
            @endforeach
        </ul>
        <div class="chalet-timeline" tabindex="0" role="region" aria-label="Ночи проживания, {{ $monthLabel }}"
            x-data x-init="$nextTick(() => { if ($refs.today) $el.scrollLeft = $refs.today.offsetLeft - $refs.roomColumn.offsetWidth })">
            <table>
                <caption class="chalet-sr-only">Занятость номеров по ночам, {{ $monthLabel }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="chalet-timeline__room" x-ref="roomColumn">Номер</th>
                        @foreach ($days as $day)
                            <th scope="col" @class(['chalet-timeline__day', 'is-today' => $day->isSameDay($today), 'is-week-start' => $day->isMonday()])
                                @if ($day->isSameDay($today)) x-ref="today" aria-current="date" @endif>
                                <time datetime="{{ $day->toDateString() }}" aria-label="{{ $day->locale('ru')->isoFormat('D MMMM, dddd') }}">
                                    <span>{{ $day->locale('ru')->isoFormat('dd') }}</span>
                                    <strong>{{ $day->day }}</strong>
                                </time>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <th scope="row" class="chalet-timeline__room">
                                <strong>{{ $room->name }}</strong>
                                <span>Мест: {{ $room->capacity }}</span>
                            </th>
                            @foreach ($days as $day)
                                @php
                                    $date = $day->toDateString();
                                    $terms = ($occupied[$room->id] ?? collect())->filter(fn ($term) => $term->arrival <= $date && $term->departure > $date);
                                @endphp
                                <td @class(['is-week-start' => $day->isMonday()])>
                                    @forelse ($terms as $term)
                                        @php
                                            $state = $term->stay->source === 'maintenance' ? 'maintenance' : $term->status;
                                            [$label, $icon] = $states[$state];
                                            $description = "$label · {$term->stay->name} · {$room->name} · {$date}";
                                        @endphp
                                        <a class="chalet-slot chalet-state chalet-state--{{ $state }}"
                                            href="{{ $calendarUrl(['stay' => $term->stay_id]) }}#selected"
                                            aria-label="{{ $description }}" title="{{ $description }}">
                                            <x-filament::icon :icon="$icon" />
                                        </a>
                                    @empty
                                        @php($description = "Добавить бронь · {$room->name} · {$date}")
                                        <a class="chalet-slot chalet-slot--free"
                                            href="{{ $calendarUrl(['tab' => 'manual', 'arrival' => $date, 'room' => $room->id]) }}#manual"
                                            aria-label="{{ $description }}" title="{{ $description }}">
                                            <x-filament::icon icon="heroicon-m-plus" />
                                        </a>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="chalet-calendar__hint">Прокрутите таблицу по горизонтали, чтобы увидеть остальные даты.</p>
    @endif
</section>
<section class="chalet-requests" aria-labelledby="chalet-requests-title">
    <h2 id="chalet-requests-title">Заявки с сайта</h2>
    @forelse ($requests as $item)
        <a class="desk-entry" href="{{ $calendarUrl(['stay' => $item->id]) }}#selected">
            <strong>{{ $item->name }}</strong>
            <span>{{ $item->arrival }} — {{ $item->departure }} · {{ $item->residents }} чел.</span>
            <x-filament::badge color="gray">{{ $item->label() }}</x-filament::badge>
        </a>
    @empty
        <p>Новых заявок нет.</p>
    @endforelse
</section>
