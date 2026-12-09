@php($existing = isset($stay) ? $stay->held() ?? $stay->confirmed() : null)
<fieldset>
    <legend>Номера</legend>
    @foreach ($rooms as $room)
        <label><input type="checkbox" name="rooms[]" value="{{ $room->id }}" @checked(in_array($room->id, old('rooms', $existing?->rooms->modelKeys() ?? array_filter([request('room')]))))>
            {{ $room->name }} · мест: {{ $room->capacity }}</label>
    @endforeach
</fieldset>
<label>Заезд<input required name="arrival" type="date"
        value="{{ old('arrival', request('arrival') ?? ($existing?->arrival ?? ($stay->arrival ?? $days->first()))) }}"></label>
<label>Выезд<input required name="departure" type="date"
        value="{{ old('departure', request('departure') ?? ($existing?->departure ?? ($stay->departure ?? ''))) }}"></label>
<label>Стоимость за весь срок, ₽<input required type="number" min="0" step="0.01" name="price"
        value="{{ old('price', $existing ? $existing->price_cents / 100 : '') }}"></label>
