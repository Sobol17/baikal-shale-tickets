<?php

namespace App\Filament\Pages;

use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\Models\StayTerms;
use App\Modules\Stays\RoomAvailability;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class ChaletCalendar extends Page
{
    protected static ?string $title = 'Календарь Шале';

    protected static ?string $slug = 'chalet-calendar';

    protected string $view = 'filament.chalet-calendar';

    protected function getViewData(): array
    {
        $input = request()->validate(['week' => 'nullable|date_format:Y-m-d', 'stay' => 'nullable|integer', 'room' => 'nullable|integer', 'arrival' => 'nullable|date_format:Y-m-d', 'departure' => 'nullable|date_format:Y-m-d']);
        $first = Carbon::parse($input['week'] ?? today('Asia/Irkutsk')->toDateString());
        $days = collect(range(0, 6))->map(fn ($i) => $first->copy()->addDays($i)->toDateString());
        $occupied = StayTerms::occupying()->with('rooms', 'stay')->where('arrival', '<=', $days->last())->where('departure', '>', $days->first())->get();
        $selected = isset($input['stay']) ? Stay::with('booking.excursion')->findOrFail($input['stay']) : null;

        return [
            'rooms' => Room::orderBy('name')->get(), 'days' => $days, 'first' => $first, 'occupied' => $occupied, 'selected' => $selected,
            'requests' => Stay::whereIn('state', ['requested', 'review'])->orderBy('created_at')->get(),
            'register' => Stay::latest('id')->paginate(30)->withQueryString(),
            'suggestions' => $selected && in_array($selected->currentState(), ['requested', 'expired', 'review', 'unavailable'], true) ? app(RoomAvailability::class)->nearest($selected) : [],
        ];
    }
}
