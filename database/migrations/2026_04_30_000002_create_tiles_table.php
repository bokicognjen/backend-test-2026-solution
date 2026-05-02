<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('tile_index');
            $table->boolean('is_revealed')->default(false);
            $table->timestamps();

            $table->unique(['game_id', 'tile_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiles');
    }
};
