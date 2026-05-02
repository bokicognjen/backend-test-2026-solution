<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiles', function (Blueprint $table) {
            $table->index(
                ['game_id', 'is_revealed', 'prize_id'],
                'tiles_game_revealed_prize_index'
            );
        });

        Schema::table('prize_wins', function (Blueprint $table) {
            $table->index(
                ['prize_id', 'created_at'],
                'prize_wins_prize_id_created_at_index'
            );
        });

        Schema::table('prizes', function (Blueprint $table) {
            $table->index(
                ['campaign_id', 'segment'],
                'prizes_campaign_id_segment_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('tiles', function (Blueprint $table) {
            $table->dropIndex('tiles_game_revealed_prize_index');
        });

        Schema::table('prize_wins', function (Blueprint $table) {
            $table->dropIndex('prize_wins_prize_id_created_at_index');
        });

        Schema::table('prizes', function (Blueprint $table) {
            $table->dropIndex('prizes_campaign_id_segment_index');
        });
    }
};
