<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    use HasFactory;

    protected $fillable = ['campaign_id', 'prize_id', 'account', 'segment', 'finished_at'];

    protected function casts(): array
    {
        return [
            'finished_at' => 'datetime',
        ];
    }

    public static function filter(?string $account = null, ?string $prizeName = null, ?string $fromDate = null, ?string $tillDate = null)
    {
        $query = self::query();
        $campaign = Campaign::find(session('activeCampaign'));

        if ($account) {
            $query->where('games.account', 'like', '%'.$account.'%');
        }

        if ($prizeName) {
            $query->whereHas('prize', fn ($q) => $q->where('name', 'LIKE', "%{$prizeName}%"));
        }

        if ($fromDate && $campaign) {
            $query->where('games.finished_at', '>=', Carbon::parse($fromDate, $campaign->timezone)->startOfDay());
        }

        if ($tillDate && $campaign) {
            $query->where('games.finished_at', '<=', Carbon::parse($tillDate, $campaign->timezone)->endOfDay());
        }

        return $query;
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    public function tiles(): HasMany
    {
        return $this->hasMany(Tile::class);
    }

    public function prizeWins(): HasMany
    {
        return $this->hasMany(PrizeWin::class);
    }
}
