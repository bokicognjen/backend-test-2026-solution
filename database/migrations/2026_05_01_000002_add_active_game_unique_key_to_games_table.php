<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Generated column: 1 for active games, NULL for finished ones.
            // MySQL unique indexes ignore NULL, so only one active game per
            // (campaign_id, account, segment) is enforced at the DB level.
            $table->tinyInteger('active_game_unique_key')
                ->nullable()
                ->storedAs('CASE WHEN finished_at IS NULL THEN 1 ELSE NULL END')
                ->after('finished_at');

            $table->unique(
                ['campaign_id', 'account', 'segment', 'active_game_unique_key'],
                'games_one_active_per_account'
            );
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropUnique('games_one_active_per_account');
            $table->dropColumn('active_game_unique_key');
        });
    }
};
