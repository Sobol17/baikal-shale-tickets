@php($editing = (string)old('room_key') === (string)($item?->id ?? 'new'))
<form class="desk-form" method="post" action="{{ route('chalet.room', $item ? ['room' => $item] : []) }}">
    @csrf
    <input type="hidden" name="room_key" value="{{ $item?->id ?? 'new' }}">
    <label>Название номера<input name="name" required maxlength="255" value="{{ $editing ? old('name') : $item?->name }}">@if($editing) @error('name')<small>{{ $message }}</small>@enderror @endif</label>
    <label>Вместимость<input name="capacity" type="number" required min="1" max="999" value="{{ $editing ? old('capacity') : $item?->capacity }}">@if($editing) @error('capacity')<small>{{ $message }}</small>@enderror @endif</label>
    <div class="desk-actions"><x-filament::button type="submit">{{ $item ? 'Сохранить изменения' : 'Добавить номер' }}</x-filament::button></div>
</form>
