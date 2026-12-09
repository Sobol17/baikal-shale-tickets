<?php

namespace App\Modules\Stays\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'capacity'];
}
