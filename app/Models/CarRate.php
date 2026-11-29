<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarRate extends Model
{
    protected $fillable = ['car_id', 'destination_type', 'duration_bracket', 'amount'];
}
