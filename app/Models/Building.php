<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    use HasFactory;

    // Tambahkan ini agar data bisa disimpan lewat Controller
    protected $fillable = [
        'user_id', 
        'type', 
        'x_coord', 
        'y_coord', 
        'level', 
        'hp', 
        'last_harvest'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
