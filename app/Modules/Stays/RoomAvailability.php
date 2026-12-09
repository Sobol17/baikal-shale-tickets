<?php

namespace App\Modules\Stays;

use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\Models\StayTerms;
use Illuminate\Support\Carbon;

class RoomAvailability
{
    /** Availability changes at an occupied interval's end, or one stay length before its start. */
    public function nearest(Stay $stay): array
    {
        $today = today('Asia/Irkutsk')->toDateString();
        $wanted = Carbon::parse($stay->arrival);
        $nights = (int) $wanted->diffInDays(Carbon::parse($stay->departure));
        $busy = StayTerms::query()->occupying()->where('stay_id', '!=', $stay->id)->where('departure', '>', $today)->with('rooms')->get();
        $rooms = Room::orderBy('name')->get();
        $candidates = [max($today, $stay->arrival), $today];
        foreach ($busy as $term) {
            $candidates[] = $term->departure;
            $candidates[] = Carbon::parse($term->arrival)->subDays($nights)->toDateString();
        }
        $options = [];
        foreach (array_unique($candidates) as $arrival) {
            if ($arrival < $today) {
                continue;
            }
            $departure = Carbon::parse($arrival)->addDays($nights)->toDateString();
            $taken = $busy->filter(fn ($t) => $t->arrival < $departure && $t->departure > $arrival)->flatMap(fn ($t) => $t->rooms->modelKeys());
            $available = $rooms->whereNotIn('id', $taken);
            if ($available->sum('capacity') >= $stay->residents) {
                $options[] = compact('arrival', 'departure', 'available');
            }
        }
        usort($options, fn ($a, $b) => abs($wanted->diffInDays($a['arrival'])) <=> abs($wanted->diffInDays($b['arrival'])) ?: strcmp($b['arrival'], $a['arrival']));

        return array_slice($options, 0, 3);
    }
}
