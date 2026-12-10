<section class="chalet-inventory" aria-labelledby="chalet-inventory-title">
    <header class="chalet-inventory__header">
        <h2 id="chalet-inventory-title">Номерной фонд</h2>
        @include('filament.chalet-room-form', ['item' => null])
    </header>

    @if ($rooms->isEmpty())
        <div class="chalet-inventory__empty">
            <x-filament::icon icon="heroicon-o-building-office-2" />
            <p>Номеров пока нет</p>
        </div>
    @else
        <div class="chalet-inventory__list">
            <table aria-labelledby="chalet-inventory-title">
                <thead>
                    <tr>
                        <th scope="col">Номер</th>
                        <th scope="col">Вместимость</th>
                        <th scope="col"><span class="chalet-sr-only">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <th scope="row">{{ $room->name }}</th>
                            <td>{{ $room->capacity }}</td>
                            <td>@include('filament.chalet-room-form', ['item' => $room])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
