<x-filament-panels::page>
    @vite('resources/css/chalet-calendar.css')
    @php
        $tab = $selected ? 'selected' : request('tab', request('room') ? 'manual' : 'week');
        $tab = $selected || in_array($tab, ['week','manual','rooms','register'], true) ? $tab : 'week';
    @endphp
    <div class="chalet">
        <nav class="desk-nav" aria-label="Управление проживанием">
            @foreach (['week'=>'Календарь', 'manual'=>'Новая запись', 'register'=>'Все брони', 'rooms'=>'Номерной фонд'] as $key => $title)
                <a href="?tab={{ $key }}&week={{ $days->first() }}" @if($tab === $key) aria-current="page" @endif>{{ $title }}</a>
            @endforeach
        </nav>
        @include('guest.feedback')
        @switch($tab)
            @case('selected')
                <a href="?week={{ $days->first() }}">← К календарю</a>
                @include('filament.chalet-selected')
                @break
            @case('manual')
                @include('filament.chalet-manual')
                @break
            @case('rooms')
                @include('filament.chalet-rooms')
                @break
            @case('register')
                <section class="desk-panel"><h2>Все записи календаря</h2>
                    @forelse ($register as $entry)
                        <a class="desk-entry" href="?stay={{ $entry->id }}&week={{ $entry->arrival }}#selected">
                            <strong>{{ $entry->name }}</strong><span>{{ $entry->arrival }} — {{ $entry->departure }}</span><span>{{ $entry->label() }}</span>
                        </a>
                    @empty <p>Записей пока нет.</p> @endforelse
                    {{ $register->links() }}
                </section>
                @break
            @default
                @include('filament.chalet-week')
        @endswitch
    </div>
</x-filament-panels::page>
