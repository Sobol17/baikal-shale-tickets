<x-filament-panels::page>
    @vite('resources/css/chalet-calendar.css')
    <div class="chalet">
        <nav class="desk-nav" aria-label="Управление проживанием">
            @foreach (['calendar' => 'Календарь', 'manual' => 'Новая запись', 'register' => 'Все брони', 'rooms' => 'Номерной фонд'] as $key => $title)
                @php($active = $key === $tab || ($key === 'calendar' && $tab === 'selected'))
                <x-filament::link :href="$calendarUrl(['tab' => $key])" :color="$active ? 'primary' : 'gray'"
                    :aria-current="$active ? 'page' : null">{{ $title }}</x-filament::link>
            @endforeach
        </nav>
        @unless ($tab === 'rooms' && old('room_key'))
            @include('guest.feedback')
        @endunless
        @switch($tab)
            @case('selected')
                <x-filament::link :href="$calendarUrl()" color="gray" icon="heroicon-m-arrow-left">К календарю</x-filament::link>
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
                @include('filament.chalet-month')
        @endswitch
    </div>
</x-filament-panels::page>
