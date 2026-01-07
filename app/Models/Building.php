<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    // Ini supaya kita bisa input data sekaligus ke kolom-kolom ini
    protected $fillable = ['user_id', 'type', 'level', 'hp', 'x_coord', 'y_coord', 'last_harvest'];
}
