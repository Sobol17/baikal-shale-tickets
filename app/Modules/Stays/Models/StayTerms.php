<?php

namespace App\Modules\Stays\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StayTerms extends Model
{
    protected $table = 'stay_terms';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'room_stay_terms', 'terms_id', 'room_id');
    }

    public function stay(): BelongsTo
    {
        return $this->belongsTo(Stay::class);
    }

    public function scopeOccupying(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($h) => $h->where('status', 'held')->where('expires_at', '>', now())));
    }
}
