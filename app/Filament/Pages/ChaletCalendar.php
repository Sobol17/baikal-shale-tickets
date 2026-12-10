<?php

namespace App\Filament\Pages;

use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\Models\StayTerms;
use App\Modules\Stays\RoomAvailability;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;

class ChaletCalendar extends Page
{
    protected static ?string $title = 'Календарь Шале';

    protected static ?string $slug = 'chalet-calendar';

    protected string $view = 'filament.chalet-calendar';

    protected function getViewData(): array
    {
        $input = request()->validate([
            'month' => 'required_with:year|integer|between:1,12',
            'year' => 'required_with:month|integer|between:1,9999',
            'week' => 'nullable|date_format:Y-m-d',
            'stay' => 'nullable|integer',
            'room' => 'nullable|integer',
            'arrival' => 'nullable|date_format:Y-m-d',
            'departure' => 'nullable|date_format:Y-m-d',
        ]);

        $today = today('Asia/Irkutsk')->toImmutable();
        $date = isset($input['week']) ? CarbonImmutable::parse($input['week'], $today->timezone) : $today;
        $month = isset($input['year'], $input['month'])
            ? $today->setDate((int) $input['year'], (int) $input['month'], 1)
            : $date->startOfMonth();
        $days = collect(range(0, $month->daysInMonth - 1))->map(fn (int $offset) => $month->addDays($offset));
        $selected = isset($input['stay']) ? Stay::with('booking.excursion')->findOrFail($input['stay']) : null;
        $tab = request('tab', isset($input['room']) ? 'manual' : 'calendar');
        $tab = $selected ? 'selected' : (in_array($tab, ['manual', 'register', 'rooms'], true) ? $tab : 'calendar');

        $occupied = $tab === 'calendar'
            ? StayTerms::occupying()
                ->with('rooms', 'stay')
                ->where('arrival', '<=', $month->endOfMonth()->toDateString())
                ->where('departure', '>', $month->toDateString())
                ->get()
                ->flatMap(fn (StayTerms $term) => $term->rooms->map(fn (Room $room) => ['room' => $room->id, 'term' => $term]))
                ->groupBy('room')
                ->map(fn ($entries) => $entries->pluck('term'))
            : collect();

        return [
            'tab' => $tab,
            'rooms' => Room::orderBy('name')->get(),
            'days' => $days,
            'month' => $month,
            'today' => $today,
            'defaultArrival' => ($date->isSameMonth($month) ? $date : $month)->toDateString(),
            'occupied' => $occupied,
            'selected' => $selected,
            'calendarUrl' => fn (array $params = []) => static::getUrl($params + ['month' => $month->month, 'year' => $month->year]),
            'requests' => $tab === 'calendar' ? Stay::whereIn('state', ['requested', 'review'])->orderBy('created_at')->get() : collect(),
            'register' => $tab === 'register' ? Stay::latest('id')->paginate(30)->withQueryString() : null,
            'suggestions' => $selected && in_array($selected->currentState(), ['requested', 'expired', 'review', 'unavailable'], true) ? app(RoomAvailability::class)->nearest($selected) : [],
        ];
    }
}
