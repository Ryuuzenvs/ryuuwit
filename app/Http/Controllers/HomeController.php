<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Building; // <--- Tambahkan ini
use App\Models\User;     // <--- Tambahkan ini juga buat jaga-jaga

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
}
