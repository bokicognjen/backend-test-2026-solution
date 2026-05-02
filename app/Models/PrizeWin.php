<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrizeWin extends Model
{
    use HasFactory;
    protected $fillable = ['prize_id', 'game_id'];

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
