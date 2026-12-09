@php($repair = request('kind') === 'maintenance')
<section class="desk-panel" id="manual">
    <h2>{{ $repair ? 'Закрытие на ремонт' : 'Ручная бронь' }}</h2>
    <nav class="desk-modes" aria-label="Тип записи">
        <a href="{{ request()->fullUrlWithQuery(['kind'=>'manual']) }}" @unless($repair) aria-current="page" @endunless>Проживание</a>
        <a href="{{ request()->fullUrlWithQuery(['kind'=>'maintenance']) }}" @if($repair) aria-current="page" @endif>Ремонт</a>
    </nav>
    @if($rooms->isEmpty())
        <p>Для новой записи нужен хотя бы один номер. <a href="?tab=rooms">Добавить номер</a></p>
    @else
        <form class="desk-form" method="post" action="{{ route('chalet.manual') }}">@csrf
            <input type="hidden" name="source" value="{{ $repair ? 'maintenance' : 'manual' }}">
            <h3>{{ $repair ? 'Причина закрытия' : 'Данные гостя' }}</h3>
            <label>{{ $repair ? 'Причина' : 'Имя и фамилия' }}<input required name="name" maxlength="255" value="{{ old('name') }}">@error('name')<small>{{ $message }}</small>@enderror</label>
            @if($repair)
                <input type="hidden" name="residents" value="1">
            @else
                <label>Число гостей<input required name="residents" type="number" min="1" max="999" value="{{ old('residents', 1) }}">@error('residents')<small>{{ $message }}</small>@enderror</label>
                <label>Телефон<input type="tel" name="phone" value="{{ old('phone') }}"></label>
                <label>Электронная почта<input type="email" name="email" value="{{ old('email') }}">@error('email')<small>{{ $message }}</small>@enderror</label>
            @endif
            <h3>{{ $repair ? 'Период закрытия' : 'Проживание' }}</h3>
            @include('filament.chalet-terms', ['repair'=>$repair])
            <label class="desk-wide">Комментарий<textarea name="comment" rows="2" maxlength="2000">{{ old('comment') }}</textarea></label>
            <div class="desk-actions"><button>{{ $repair ? 'Закрыть на ремонт' : 'Создать бронь' }}</button></div>
        </form>
    @endif
</section>
