<?php

namespace App\Modules\Stays\Models;

use App\Modules\Bookings\Models\Booking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stay extends Model
{
    protected $guarded = ['id'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(StayTerms::class);
    }

    public function confirmed(): ?StayTerms
    {
        return $this->terms()->where('status', 'confirmed')->latest('id')->first();
    }

    public function held(): ?StayTerms
    {
        return $this->terms()->occupying()->where('status', 'held')->latest('id')->first();
    }

    public function isArchived(): bool
    {
        return $this->state === 'cancelled' || ($this->confirmed()?->departure ?? $this->departure) <= today('Asia/Irkutsk')->toDateString();
    }

    public function currentState(): string
    {
        if (in_array($this->state, ['offered', 'payable'], true) && ! $this->held()) {
            return $this->confirmed() ? 'confirmed' : 'expired';
        }

        return $this->state;
    }

    public function label(): string
    {
        return match ($this->currentState()) {
            'requested' => 'Проверяем наличие номера','offered' => 'Предложение Шале','payable' => 'Номер в резерве',
            'expired' => 'Срок резерва истёк','confirmed' => 'Проживание подтверждено','unavailable' => 'Нет свободных номеров',
            'review' => 'Предоплата получена. Уточняем наличие номера','excursion_only' => 'Только экскурсия',
            default => 'Проживание отменено',
        };
    }
}
