<?php

namespace App\Http\Controllers;

use App\Modules\Stays\Models\Room;
use App\Modules\Stays\Models\Stay;
use App\Modules\Stays\RoomInventory;
use App\Modules\Stays\StayWorkflow;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChaletAdminController extends Controller
{
    private function terms(Request $request): array
    {
        $data = $request->validate([
            'arrival' => 'required|date_format:Y-m-d', 'departure' => 'required|date_format:Y-m-d|after:arrival',
            'rooms' => 'required|array|min:1', 'rooms.*' => 'required|integer|distinct|exists:rooms,id',
            'price' => 'required|numeric|min:0|max:99999999|decimal:0,2',
            'trip_date' => 'nullable|date_format:Y-m-d', 'deadline' => 'nullable|date_format:Y-m-d\TH:i', 'consent' => 'sometimes|boolean',
        ]);
        $data['price_cents'] = (int) round($data['price'] * 100);

        return $data;
    }

    public function manual(Request $request, StayWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['source' => 'required|in:maintenance,manual', 'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:64', 'comment' => 'nullable|string|max:2000', 'residents' => 'required|integer|min:1|max:999']);
        $stay = $workflow->manual($data + $this->terms($request));

        return $this->calendar($stay);
    }

    public function room(Request $request, RoomInventory $inventory, ?Room $room = null): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('rooms')->ignore($room?->id)], 'capacity' => 'required|integer|min:1|max:999']);
        $inventory->save($room, $data);

        Notification::make()->title('Номер сохранён')->success()->send();

        return redirect()->route('filament.admin.pages.chalet-calendar', ['tab' => 'rooms']);
    }

    public function change(Request $request, Stay $stay, StayWorkflow $workflow): RedirectResponse
    {
        $mode = $request->validate(['mode' => 'required|in:offer,unavailable,cancel-stay,contact'])['mode'];
        if ($mode === 'offer') {
            $workflow->offer($stay, $this->terms($request));
        } elseif ($mode === 'contact') {
            $data = $request->validate(['name' => 'required|string|max:255', 'phone' => 'nullable|string|max:64', 'email' => [$stay->booking_id ? 'required' : 'nullable', 'email', 'max:255']]);
            $workflow->updateContact($stay, $data);
        } else {
            $workflow->decide($stay, $mode);
        }

        return $this->calendar($stay->refresh());
    }

    private function calendar(Stay $stay): RedirectResponse
    {
        return redirect()->route('filament.admin.pages.chalet-calendar', ['stay' => $stay, 'week' => $stay->held()?->arrival ?? $stay->confirmed()?->arrival ?? $stay->arrival]);
    }
}
