@extends('layouts.app')

@section('content')
<div id="transition-layer" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: black; z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.8s ease-in-out;"></div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3">
            <div class="card glass-card shadow-sm mb-3">
                <div class="card-header">Profil Pemain</div>
                <div class="card-body">
                    <h5 class="text-white">{{ Auth::user()->name }}</h5>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span>💰 Gold:</span> <strong id="gold-val">{{ Auth::user()->gold }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>⚡ Energi:</span> <strong id="energy-val">{{ Auth::user()->energy }}</strong>
                    </div>
                </div>
            </div>

            <div class="card glass-card shadow-sm">
                <div class="card-header">Menu Utama</div>
                <div class="card-body">
                    @php
                        $sawitCount = $buildings->where('type', 'sawit')->count();
                        $defenseCount = $buildings->where('type', 'defense')->count();
                        $nextPrice = 50 + ($sawitCount * 20);
                    @endphp

                    <button class="btn btn-outline-success w-100 mb-2" onclick="setMode('build')" {{ $sawitCount >= 30 ? 'disabled' : '' }}>
                        🌴 Tanam Sawit (<span id="next-price">{{ $nextPrice }}</span>)
                    </button>

                    <button class="btn btn-outline-info w-100 mb-2" onclick="setMode('build_defense')">
                        🧙 Build Defense (500)
                    </button>

                    <hr class="border-light">

                    <button class="btn btn-danger w-100 mb-3 py-3 shadow" data-bs-toggle="modal" data-bs-target="#draftModal">
                        ⚔️ SERANG LAWAN
                    </button>

                    <small class="text-muted d-block text-center">Sawit: <span id="sawit-count">{{ $sawitCount }}</span>/30</small>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div id="battle-timer" class="text-center font-weight-bold text-danger mb-2" style="display:none; font-size: 24px;">
                ⏳ <span id="timer-val">02:00</span>
            </div>
            <div class="card glass-card shadow-sm">
                <div class="card-body overflow-auto" style="max-height: 80vh;">
                    <div id="game-grid" style="display: grid; grid-template-columns: repeat(10, 50px); gap: 2px; margin: auto; width: 520px;">
                        @for ($y = 0; $y < 10; $y++)
                            @for ($x = 0; $x < 10; $x++)
                                @php $b = $buildings->where('x_coord', $x)->where('y_coord', $y)->first(); @endphp
                                <div class="cell" data-x="{{ $x }}" data-y="{{ $y }}" onclick="clickTile({{ $x }}, {{ $y }})"
                                     style="width: 50px; height: 50px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 24px; position: relative; border: 1px solid rgba(255,255,255,0.1);">
                                    @if($b) {{ $b->type == 'sawit' ? '🌴' : '🧙' }} @endif
                                </div>
                            @endfor
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="draftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card p-4">
            <h4 class="text-white">Siapkan Pasukan Serang</h4>
            <div class="row text-center text-white mt-3">
                <div class="col-4">🪖 Solo<input type="number" id="input-solo" class="form-control" value="0"></div>
                <div class="col-4">🐘 Tank<input type="number" id="input-tank" class="form-control" value="0"></div>
                <div class="col-4">🧙 Area<input type="number" id="input-area" class="form-control" value="0"></div>
            </div>
            <button class="btn btn-danger mt-4 w-100" onclick="startSearch()">CARI LAWAN (⚡ 1)</button>
        </div>
    </div>
</div>

<script>
    // --- STATE ---
    let currentMode = null;
    let attackerTroops = [];
    let battleActive = false;
    let battleTime = 20;
    let currentOpponentData = null;

    // --- MODES & BUILDING ---
    function setMode(mode) {
        currentMode = mode;
        alert("Mode " + mode + " aktif!");
    }

    function clickTile(x, y) {
        if (!currentMode) return;
        let url = currentMode === 'build' ? "{{ route('tanam.sawit') }}" : "/build-defense";
        let type = currentMode === 'build' ? 'sawit' : 'defense';

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ x: x, y: y, type: type })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const cell = document.querySelector(`.cell[data-x="${x}"][data-y="${y}"]`);
                cell.innerHTML = (type === 'sawit') ? '🌴' : '🧙';
                document.getElementById('gold-val').innerText = data.new_gold;
                currentMode = null;
            } else { alert(data.message); }
        });
    }

    // --- BATTLE SYSTEM ---
    function startSearch() {
        const layer = document.getElementById('transition-layer');
        layer.style.opacity = "1";
        layer.style.pointerEvents = "all";

        // Tutup modal
// Menutup modal secara manual tanpa butuh library bootstrap terdefinisi di JS
const modalElement = document.getElementById('draftModal');
modalElement.classList.remove('show');
modalElement.style.display = 'none';
document.body.classList.remove('modal-open');
const backdrop = document.querySelector('.modal-backdrop');
if (backdrop) backdrop.remove();

        setTimeout(() => {
            fetch('/find-opponent', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentOpponentData = data;
                    renderOpponentMap(data.buildings);
                    setTimeout(() => {
                        layer.style.opacity = "0";
                        layer.style.pointerEvents = "none";
                        startBattle();
                    }, 500);
                } else {
                    alert(data.message);
                    layer.style.opacity = "0";
                }
            });
        }, 800);
    }

    function renderOpponentMap(buildings) {
        document.querySelectorAll('.cell').forEach(cell => {
            cell.innerHTML = '';
            cell.dataset.hasBuilding = "false";
            cell.style.opacity = "1";
        });

        buildings.forEach(b => {
            const cell = document.querySelector(`.cell[data-x="${b.x_coord}"][data-y="${b.y_coord}"]`);
            if (cell) {
                cell.innerHTML = (b.type === 'sawit' ? '🌴' : '🧙') + 
                                `<div class="hp-bar-container"><div class="hp-bar-fill hp-red" style="width:100%"></div></div>`;
                cell.dataset.type = b.type;
                cell.dataset.hp = b.hp;
                cell.dataset.maxHp = b.hp;
                cell.dataset.hasBuilding = "true";
                if (b.type === 'defense') cell.style.opacity = "0"; // Hide Defense
            }
        });
    }

    function spawnTroops() {
        attackerTroops = [];
        const types = ['solo', 'tank', 'area'];
        types.forEach(type => {
            const qty = parseInt(document.getElementById('input-' + type).value) || 0;
            for(let i=0; i<qty; i++) {
                attackerTroops.push({
                    id: Math.random(),
                    type: type,
                    x: 0, y: Math.floor(Math.random()*10),
                    hp: type === 'tank' ? 50 : 15,
                    maxHp: type === 'tank' ? 50 : 15,
                    emoji: type === 'tank' ? '🐘' : (type === 'solo' ? '🪖' : '🧙')
                });
            }
        });
    }

    function startBattle() {
        battleActive = true;
        spawnTroops();
        document.getElementById('battle-timer').style.display = 'block';
        
        let timerInterval = setInterval(() => {
            if (!battleActive) { clearInterval(timerInterval); return; }
            battleTime--;
            updateTimerUI();
            
            // Pergerakan & Pertempuran
            moveUnits();
            renderUnitVisuals();
            processCombat();

            if (battleTime <= 0) { finishBattle(); clearInterval(timerInterval); }
        }, 1000);
    }

    function moveUnits() {
        attackerTroops.forEach(unit => {
            if (unit.hp <= 0) return;
            let target = findClosest(unit.type === 'tank' ? '.cell[data-type="defense"]' : '.cell[data-type="sawit"]', unit);
            if (!target) return;

            if (unit.x < target.x) unit.x++; else if (unit.x > target.x) unit.x--;
            if (unit.y < target.y) unit.y++; else if (unit.y > target.y) unit.y--;
            
            checkVision();
        });
    }

    function renderUnitVisuals() {
        document.querySelectorAll('.unit-visual').forEach(v => v.remove());
        attackerTroops.forEach(unit => {
            if (unit.hp <= 0) return;
            const cell = document.querySelector(`.cell[data-x="${unit.x}"][data-y="${unit.y}"]`);
            if (cell) {
                let div = document.createElement('div');
                div.className = 'unit-visual';
                div.innerHTML = unit.emoji;
                div.style.position = 'absolute'; cell.appendChild(div);
            }
        });
    }

    function findClosest(selector, unit) {
        let targets = Array.from(document.querySelectorAll(selector)).filter(t => parseInt(t.dataset.hp) > 0);
        let closest = null; let minDist = Infinity;
        targets.forEach(t => {
            let dist = Math.abs(unit.x - t.dataset.x) + Math.abs(unit.y - t.dataset.y);
            if (dist < minDist) { minDist = dist; closest = { x: parseInt(t.dataset.x), y: parseInt(t.dataset.y), id: t }; }
        });
        return closest;
    }

    function updateTimerUI() {
        let m = Math.floor(battleTime/60); let s = battleTime%60;
        document.getElementById('timer-val').innerText = `${m}:${s < 10 ? '0'+s : s}`;
    }

    function checkVision() {
        document.querySelectorAll('.cell[data-type="defense"]').forEach(def => {
            let visible = attackerTroops.some(atk => Math.hypot(atk.x - def.dataset.x, atk.y - def.dataset.y) <= 1.5);
            def.style.opacity = visible ? "1" : "0";
        });
    }
    
    // Fungsi sinkronisasi Gold dummy
    setInterval(() => {
        if(battleActive) return;
        let goldElement = document.getElementById('gold-val');
        let count = Array.from(document.querySelectorAll('.cell')).filter(c => c.innerText.includes('🌴')).length;
        if (count > 0) goldElement.innerText = parseInt(goldElement.innerText) + count;
    }, 1000);
function processCombat() {
    attackerTroops.forEach(unit => {
        if (unit.hp <= 0) return;

        // Unit cari target bangunan di koordinat yang sama atau sekitarnya
        let targetCell = document.querySelector(`.cell[data-x="${unit.x}"][data-y="${unit.y}"][data-has-building="true"]`);
        
        if (targetCell && targetCell.dataset.hp > 0) {
            let dmg = unit.type === 'tank' ? 2 : 5; // Damage pasukan
            targetCell.dataset.hp -= dmg;
            
            // Update Visual HP Bar Lawan
            let bar = targetCell.querySelector('.hp-bar-fill');
            if(bar) {
                let percent = (targetCell.dataset.hp / targetCell.dataset.maxHp) * 100;
                bar.style.width = percent + "%";
            }

            if (targetCell.dataset.hp <= 0) {
                targetCell.innerHTML = '🔥'; // Bangunan hancur
                targetCell.dataset.hasBuilding = "false";
            }
        }
    });
}

function finishBattle() {
    battleActive = false;
    
    // Hitung berapa bangunan yang hancur (jumlah api)
    let destroyed = Array.from(document.querySelectorAll('.cell')).filter(c => c.innerHTML.includes('🔥')).length;
    let goldGained = destroyed * 150; // Bonus per bangunan hancur

    fetch('/battle-result', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}' 
        },
        body: JSON.stringify({ gold_earned: goldGained })
    })
    .then(res => res.json())
    .then(data => {
        alert("PERTEMPURAN SELESAI!\nKamu menghancurkan " + destroyed + " bangunan.\nTotal Gold: +" + goldGained);
        location.reload(); // Refresh untuk balik ke map sendiri
    });
}
</script>

<style>
    body { background: url('bg.jpeg') no-repeat center center fixed; background-size: cover; }
    .glass-card { background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(10px); border-radius: 15px; color: #fff; border: 1px solid rgba(255,255,255,0.3); }
    .hp-bar-container { width: 80%; height: 4px; background: rgba(0,0,0,0.5); position: absolute; bottom: 2px; left: 10%; }
    .hp-bar-fill { height: 100%; }
    .hp-red { background: #dc3545; }
    .unit-visual { z-index: 10; pointer-events: none; }
    .cell:hover { background: rgba(255,255,255,0.3) !important; }
</style>
@endsection
