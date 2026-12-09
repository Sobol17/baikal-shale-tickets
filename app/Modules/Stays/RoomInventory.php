<?php

namespace App\Modules\Stays;

use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\StayTerms;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomInventory
{
    public function save(?Room $room, array $data): void
    {
        DB::transaction(function () use ($room, $data) {
            // A reservation may span several rooms. Capacity edits must see a consistent inventory.
            $inventory = Room::orderBy('id')->lockForUpdate()->get();
            $room = $room?->exists ? $inventory->findOrFail($room->id) : new Room;

            if ($room->exists && $data['capacity'] < $room->capacity) {
                $terms = StayTerms::occupying()->where('departure', '>', today('Asia/Irkutsk')->toDateString())->whereHas('rooms', fn ($q) => $q->where('rooms.id', $room->id))->with('rooms', 'stay')->get();
                foreach ($terms as $term) {
                    if ($term->rooms->sum('capacity') - $room->capacity + $data['capacity'] < $term->stay->residents) {
                        throw ValidationException::withMessages(['capacity' => 'Новая вместимость недостаточна для существующей брони.']);
                    }
                }
            }
            $room->fill($data)->save();
        });

    }
}
