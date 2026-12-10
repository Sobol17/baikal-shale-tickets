@php
    $roomKey = (string) ($item?->id ?? 'new');
    $modalId = 'chalet-room-'.$roomKey;
    $formId = $modalId.'-form';
    $submitted = (string) old('room_key') === $roomKey;
    $nameError = $submitted ? $errors->first('name') : null;
    $capacityError = $submitted ? $errors->first('capacity') : null;
    $hasErrors = $nameError || $capacityError;
@endphp
<x-filament::modal :id="$modalId" :heading="$item ? 'Редактировать номер' : 'Добавить номер'"
    :close-by-clicking-away="false" :x-init="$hasErrors ? '$nextTick(() => open())' : null">
    <x-slot name="trigger">
        @if ($item)
            <x-filament::icon-button icon="heroicon-m-pencil-square" color="gray"
                :label="'Редактировать номер '.$item->name" tooltip="Редактировать" aria-haspopup="dialog" />
        @else
            <x-filament::button icon="heroicon-m-plus" aria-haspopup="dialog">Добавить номер</x-filament::button>
        @endif
    </x-slot>

    <form class="chalet-room-form" id="{{ $formId }}" method="post"
        action="{{ route('chalet.room', $item ? ['room' => $item] : []) }}">
        @csrf
        <input type="hidden" name="room_key" value="{{ $roomKey }}">

        <div class="chalet-room-form__field">
            <label for="{{ $modalId }}-name">Название номера</label>
            <x-filament::input.wrapper :valid="! $nameError">
                <x-filament::input :id="$modalId.'-name'" name="name" required maxlength="255"
                    :autofocus="! $capacityError || $nameError"
                    :aria-invalid="$nameError ? 'true' : null"
                    :aria-describedby="$nameError ? $modalId.'-name-error' : null"
                    :value="$submitted ? old('name') : $item?->name" />
            </x-filament::input.wrapper>
            @if ($nameError)
                <small id="{{ $modalId }}-name-error" role="alert">{{ $nameError }}</small>
            @endif
        </div>
        <div class="chalet-room-form__field">
            <label for="{{ $modalId }}-capacity">Вместимость</label>
            <x-filament::input.wrapper suffix="мест" :valid="! $capacityError">
                <x-filament::input :id="$modalId.'-capacity'" name="capacity" type="number" required min="1" max="999"
                    :autofocus="$capacityError && ! $nameError"
                    :aria-invalid="$capacityError ? 'true' : null"
                    :aria-describedby="$modalId.'-capacity-help'.($capacityError ? ' '.$modalId.'-capacity-error' : '')"
                    :value="$submitted ? old('capacity') : $item?->capacity" />
            </x-filament::input.wrapper>
            @if ($capacityError)
                <small id="{{ $modalId }}-capacity-error" role="alert">{{ $capacityError }}</small>
            @endif
            <p id="{{ $modalId }}-capacity-help">Учитывается при подборе номеров для гостей.</p>
        </div>
    </form>

    <x-slot name="footer">
        <x-filament::button type="submit" :form-id="$formId">{{ $item ? 'Сохранить изменения' : 'Добавить номер' }}</x-filament::button>
        <x-filament::button color="gray" x-on:click="close()">Отмена</x-filament::button>
    </x-slot>
</x-filament::modal>
