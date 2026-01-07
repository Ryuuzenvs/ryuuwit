@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3">
            <div class="card glass-card shadow-sm mb-3">
    <div class="card-header">Profil Pemain</div>
    <div class="card-body">
        <h5 class="text-white">{{ Auth::user()->name }}</h5>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span>💰 Gold:</span>
<strong id="gold-val">{{ Auth::user()->gold }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>⚡ Energi:</span>
                        <strong id="energy-val">{{ Auth::user()->energy }}</strong>
                    </div>
                </div>
            </div>

            <div class="card glass-card shadow-sm">
    <div class="card-header">Menu Konstruksi</div>
    <div class="card-body">
        @php
            $sawitCount = $buildings->where('type', 'sawit')->count();
            $nextPrice = 50 + ($sawitCount * 20);
        @endphp

        <button id="btn-build" class="btn btn-outline-success w-100 mb-2" 
                onclick="setMode('build')" 
                {{ $sawitCount >= 30 ? 'disabled' : '' }}>
            🌴 Tanam Sawit (<span id="next-price">{{ $nextPrice }}</span> Gold)
        </button>

        <div class="progress mb-1" style="height: 10px;">
            <div id="sawit-progress" class="progress-bar bg-success" role="progressbar" 
                 style="width: {{ ($sawitCount / 30) * 100 }}%"></div>
        </div>
        <small class="text-muted d-block text-center mb-3">
            Lahan: <span id="sawit-count">{{ $sawitCount }}</span>/30
        </small>

        <small class="text-muted text-center d-block">Klik petak di map setelah pilih menu</small>
    </div>
</div>

<div class="col-md-9">
    <div class="card glass-card shadow-sm">
        <div class="card-body overflow-auto" style="max-height: 80vh; background: transparent !important;">
            <div id="game-grid" style="
                display: grid; 
                grid-template-columns: repeat(10, 50px); 
                grid-template-rows: repeat(10, 50px); 
                gap: 2px; 
                margin: auto; /* Biar ke tengah */
                ... (sisanya sama)
            ">
                        @for ($y = 0; $y < 10; $y++)
                            @for ($x = 0; $x < 10; $x++)
                                @php 
                                    $b = $buildings->where('x_coord', $x)->where('y_coord', $y)->first(); 
                                @endphp
                                <div class="cell" 
                                     data-x="{{ $x }}" 
                                     data-y="{{ $y }}"
                                     onclick="clickTile({{ $x }}, {{ $y }})"
                                     style="
                                        width: 50px; 
                                        height: 50px; 
                                        background-color: #fff; 
                                        display: flex; 
                                        align-items: center; 
                                        justify-content: center; 
                                        cursor: pointer;
                                        font-size: 24px;
                                     ">
                                    @if($b)
                                        🌴
                                    @endif
                                </div>
                            @endfor
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentMode = null;

function setMode(mode) {
    currentMode = mode;
    // Kasih feedback visual sederhana
    alert("Mode " + mode + " aktif! Klik petak kosong.");
}

function clickTile(x, y) {
    if (currentMode === 'build') {
        fetch("{{ route('tanam.sawit') }}", { 
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json', // Tambahkan ini agar server tahu kita minta JSON
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
    },
    body: JSON.stringify({ x: x, y: y })
})
        .then(response => {
            if (!response.ok) throw response; // Tangkap kalau error 400/500
            return response.json();
        })
        .then(data => {
            if (data.success) {
                document.getElementById('gold-val').innerText = data.new_gold;
                document.getElementById('next-price').innerText = data.next_price; // Harga naik!
                
                const cell = document.querySelector(`.cell[data-x="${x}"][data-y="${y}"]`);
                cell.innerHTML = '🌴';
                
                // Update Progress Bar Lahan
                let count = parseInt(document.getElementById('sawit-count').innerText) + 1;
                document.getElementById('sawit-count').innerText = count;
                document.getElementById('sawit-progress').style.width = (count/30*100) + '%';
                
                currentMode = null;
            } else {
                alert(data.message);
            }
        })
        .catch(err => {
            console.error("Gagal Tanam:", err);
            alert("Sesi habis atau server error. Coba refresh halaman.");
        });
    }
}
// Fungsi untuk minta Server update Gold (panggil tiap 30 detik agar sinkron)
function syncGoldFromServer() {
    fetch('/collect-gold', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.added_gold > 0) {
            console.log("Berhasil panen otomatis: " + data.added_gold);
            document.getElementById('gold-val').innerText = data.new_total;
        }
    });
}

// Jalankan sync tiap 30 detik
setInterval(syncGoldFromServer, 30000);

// Visual update tiap 10 detik (Hanya buat gaya-gayaan di UI)
setInterval(() => {
    let goldElement = document.getElementById('gold-val');
    if (goldElement) {
        let currentGold = parseInt(goldElement.innerText);
        // Menghitung jumlah sawit yang ada di grid secara manual
        let count = Array.from(document.querySelectorAll('.cell')).filter(c => c.innerText.includes('🌴')).length;
        
        if (count > 0) {
            // Visual saja: nambah 1 gold per pohon tiap 10 detik di UI
            goldElement.innerText = currentGold + count;
        }
    }
}, 1000);
</script>

<style>
body {
    /* Background gambar kebun/alam */
    background: url('bg.jpeg') no-repeat center center fixed;
    background-size: cover;
}

/* Efek Transparan Blur (Glassmorphism) */
.glass-card {
    background: rgba(255, 255, 255, 0.2); /* Transparansi putih 20% */
    backdrop-filter: blur(10px); /* Efek Blur */
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 15px;
    color: #fff; /* Teks putih agar kontras */
}

.glass-card .card-header {
    background: rgba(0, 0, 0, 0.2) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 15px 15px 0 0 !important;
    color: #fff;
    font-weight: bold;
}

/* Grid transparan */
.cell {
    background-color: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    border-radius: 4px;
    transition: all 0.2s;
}

.cell:hover {
    background-color: rgba(255, 255, 255, 0.4) !important;
    transform: scale(1.05);
}

#game-grid {


    border-radius: 20px;

}
    .cell:hover { background-color: #e9ecef !important; }
</style>
@endsection
