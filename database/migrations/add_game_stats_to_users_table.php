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
    Schema::table('users', function (Blueprint $table) {
        $table->integer('gold')->default(1000);
        $table->integer('energy')->default(10);
        $table->boolean('is_attacked')->default(false);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        
    }
};
