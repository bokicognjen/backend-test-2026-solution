<?php

namespace App\Livewire\Backstage;

use App\Models\Game;

class GameTable extends TableComponent
{
    public $sortField = 'finished_at';

    public $extraFilters = 'games-filters';

    public $prizeName = null;

    public $account = null;

    public $startDate = null;

    public $endDate = null;

    public function export() {}

    public function render()
    {
        $columns = [
            [
                'title' => 'account',
                'sort' => true,
            ],

            [
                'title' => 'prize',
                'attribute' => 'prize_name',
                'sort' => true,
            ],

            [
                'title' => 'started at',
                'attribute' => 'created_at',
                'sort' => true,
            ],

            [
                'title' => 'finished at',
                'attribute' => 'finished_at',
                'sort' => true,
            ],
        ];

        return view('livewire.backstage.table', [
            'columns' => $columns,
            'resource' => 'games',
            'rows' => Game::filter($this->account, $this->prizeName, $this->startDate, $this->endDate)
                ->leftJoin('prizes', 'prizes.id', '=', 'games.prize_id')
                ->where('games.campaign_id', session('activeCampaign'))
                ->select('games.*', 'prizes.name as prize_name')
                ->orderBy($this->sortField, $this->sortDesc ? 'DESC' : 'ASC')
                ->paginate($this->perPage),
        ]);
    }
}
