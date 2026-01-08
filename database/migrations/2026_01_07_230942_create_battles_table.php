<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('battles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('attacker_id')->constrained('users');
    $table->foreignId('defender_id')->constrained('users');
    $table->json('attacker_troops'); // Simpan posisi & HP pasukan penyerang
    $table->json('logs'); // Catatan bangunan yang hancur
    $table->integer('time_remaining')->default(120); // 2 Menit (120 detik)
    $table->string('status')->default('ongoing'); // ongoing, won, lost
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('battles');
    }
};
