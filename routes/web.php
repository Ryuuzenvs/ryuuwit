<?php

use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Building;
use App\Models\User;
use App\Http\Controllers\HomeController; // <--- PASTIKAN BARIS INI ADA!

// 1. Welcome Page
Route::get('/', function () {
    return view('welcome');
});

// 2. Auth Routes (Login/Register)
Auth::routes();

// 3. Grup Route Game (Harus Login)
Route::middleware(['auth'])->group(function () {
    
    // Halaman Utama Game
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    // Logic Tanam Sawit
Route::post('/tanam', function (Request $request) {
        $user = Auth::user();

        // VALIDASI 1: Cek Jumlah Sawit (Max 30)
        $sawitCount = Building::where('user_id', $user->id)->where('type', 'sawit')->count();
        if ($sawitCount >= 30) {
            return response()->json(['success' => false, 'message' => 'Lahan penuh! Maksimal 30 sawit.'], 400);
        }

        // VALIDASI 2: Harga Scaling (50 + n*20)
        $price = 50 + ($sawitCount * 20);
        if ($user->gold < $price) {
            return response()->json(['success' => false, 'message' => 'Gold tidak cukup! Butuh ' . $price], 400);
        }

        // VALIDASI 3: Cek Koordinat
        $exists = Building::where('user_id', $user->id)
                          ->where('x_coord', $request->x)
                          ->where('y_coord', $request->y)
                          ->exists();
        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Petak sudah terisi!'], 400);
        }

        // SIMPAN
        Building::create([
            'user_id' => $user->id,
            'x_coord' => $request->x,
            'y_coord' => $request->y,
            'type' => 'sawit',
            'level' => 1,
            'hp' => 6,
            'last_harvest' => now()
        ]);

        // POTONG SALDO
        $user->decrement('gold', $price);

        return response()->json([
            'success' => true,
            'new_gold' => $user->gold,
            'next_price' => 50 + (($sawitCount + 1) * 20)
        ]);
        return response()->json(['success' => true, 'message' => 'Berhasil!']);

})->name('tanam.sawit');

    // Logic Panen Otomatis
    Route::post('/collect-gold', function () {
        $user = Auth::user();
        $buildings = Building::where('user_id', $user->id)->get();
        $total = 0;
        foreach($buildings as $b) {
            $diff = now()->diffInMinutes($b->last_harvest); // Per Menit
            if($diff > 0) {
                $total += $diff * $b->level;
                $b->update(['last_harvest' => now()]);
            }
        }
        $user->increment('gold', $total);
        return response()->json(['success' => true, 'added' => $total, 'new_total' => $user->gold]);
    });
});

Route::post('/build-defense', [App\Http\Controllers\HomeController::class, 'buildDefense'])->name('build.defense');

Route::post('/find-opponent', [HomeController::class, 'findOpponent'])->name('find.opponent');

Route::post('/battle-result', [HomeController::class, 'battleResult'])->name('battle.result');

Route::post('/start-battle', [App\Http\Controllers\HomeController::class, 'startBattle']);
