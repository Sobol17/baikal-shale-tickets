<form class="week-switch" method="get"><a href="?week={{ $first->copy()->subWeek()->toDateString() }}">← Неделя</a>
    <label>Неделя с<input type="date" name="week"
            value="{{ $days->first() }}"></label><button>Показать</button>
    <a href="?week={{ $first->copy()->addWeek()->toDateString() }}">Неделя →</a>
</form>
<div class="week-scroll" tabindex="0" aria-label="Таблица занятости номеров">
    <table>
        <caption>Занятость номеров · ночь с указанной даты</caption>
        <thead>
            <tr>
                <th scope="col">Номер</th>
                @foreach ($days as $day)
                    <th scope="col">{{ substr($day, 8) }}.{{ substr($day, 5, 2) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rooms as $room)
                <tr>
                    <th scope="row">{{ $room->name }} · {{ $room->capacity }} мест</th>
                    @foreach ($days as $day)
                        <td>
                            @forelse($occupied->filter(fn($term)=>$term->arrival <= $day && $term->departure > $day && $term->rooms->contains($room)) as $term)
                                <a class="{{ $term->status === 'held' ? 'hold' : 'booked' }}"
                                    href="?week={{ $days->first() }}&stay={{ $term->stay_id }}#selected">{{ $term->status === 'held' ? 'Резерв' : ($term->stay->source === 'maintenance' ? 'Закрыт' : 'Бронь') }}
                                    · {{ $term->stay->name }}</a>
                            @empty<a aria-label="Добавить бронь {{ $room->name }} {{ $day }}"
                                    href="?tab=manual&week={{ $days->first() }}&arrival={{ $day }}&room={{ $room->id }}#manual">＋</a>
                            @endforelse
                        </td>
                    @endforeach
                </tr>
            @endforeach
            @if ($rooms->isEmpty())
                <tr><td colspan="8">Номеров пока нет. <a href="?tab=rooms">Добавить первый номер</a></td></tr>
            @endif
        </tbody>
    </table>
</div>
<section class="desk-panel">
    <h2>Заявки с сайта</h2>
    @forelse($requests as $item)
        <p><a href="?week={{ $item->arrival }}&stay={{ $item->id }}#selected">{{ $item->name }} ·
                {{ $item->arrival }} — {{ $item->departure }} · {{ $item->residents }} чел. ·
            {{ $item->label() }}</a></p>@empty<p>Новых заявок нет.</p>
    @endforelse
</section>
