<section class="desk-panel">
    <h2>Номерной фонд</h2>
    <p>Вместимость используется при подборе номеров для гостя.</p>
    @foreach ($rooms as $room)
        <details class="desk-room" @if(old('room_key') == $room->id) open @endif>
            <summary>{{ $room->name }} <span>· {{ $room->capacity }} мест</span></summary>
            @include('filament.chalet-room-form', ['item' => $room])
        </details>
    @endforeach
    <details class="desk-room" @if($rooms->isEmpty() || old('room_key') === 'new') open @endif>
        <summary>Добавить номер</summary>
        @include('filament.chalet-room-form', ['item' => null])
    </details>
</section>
