<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Building; // <--- Tambahkan ini
use App\Models\User;     // <--- Tambahkan ini juga buat jaga-jaga
use Illuminate\Support\Facades\Auth; // <--- WAJIB TAMBAHKAN INI DI SINI!

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
{
    // Ambil data bangunan milik user yang sedang login
    $buildings = \App\Models\Building::where('user_id', auth()->id())->get();
    
    // Kirim data ke view home
    return view('home', compact('buildings'));
    }

    public function buildDefense(Request $request)
{
    $user = Auth::user();
    $cost = 500; // Harga Penyihir

    if ($user->gold < $cost) {
        return response()->json(['success' => false, 'message' => 'Gold tidak cukup!']);
    }

    // Cek limit defense (maks 8)
    $defenseCount = \App\Models\Building::where('user_id', $user->id)->where('type', 'defense')->count();
    if ($defenseCount >= 8) {
        return response()->json(['success' => false, 'message' => 'Maksimal 8 Defense!']);
    }

    // Simpan ke database
    $building = \App\Models\Building::create([
        'user_id' => $user->id,
        'type' => 'defense',
        'x_coord' => $request->x,
        'y_coord' => $request->y,
        'hp' => 20 // HP Penyihir lebih tebal dari sawit
    ]);

    $user->decrement('gold', $cost);

    return response()->json([
        'success' => true, 
        'new_gold' => $user->gold,
        'type' => 'defense'
    ]);
}

public function findOpponent(Request $request)
{
    try {
        $me = Auth::user();

        // Cari user lain yang bukan saya
        // Kita ambil user ID 99 (Bot) atau user mana saja yang punya bangunan
        $opponent = \App\Models\User::where('id', '!=', $me->id)
            ->whereHas('buildings') // Pastikan dia punya bangunan biar gak perang di lahan kosong
            ->inRandomOrder()
            ->first();

        if (!$opponent) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada lawan ditemukan. Coba jalankan SQL Bot dulu!'
            ], 200); // Gunakan 200 agar JS tidak error
        }

        $buildings = $opponent->buildings()->get(['type', 'x_coord', 'y_coord', 'hp']);

        return response()->json([
            'success' => true,
            'opponent_id' => $opponent->id,
            'opponent_name' => $opponent->name,
            'buildings' => $buildings
        ]);

    } catch (\Exception $e) {
        // Jika ada error, kirim pesan errornya ke console JS
        return response()->json([
            'success' => false,
            'message' => 'Server Error: ' . $e->getMessage()
        ], 500);
    }
}

public function battleResult(Request $request) {
    $user = Auth::user();
    $goldEarned = $request->gold_earned;

    // Tambah gold hasil rampokan
    $user->increment('gold', $goldEarned);

    return response()->json([
        'success' => true,
        'message' => 'Berhasil membawa pulang ' . $goldEarned . ' Gold!'
    ]);
}

}
