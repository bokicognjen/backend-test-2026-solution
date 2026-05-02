<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Prize;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PrizeSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        Prize::truncate();
        Schema::enableForeignKeyConstraints();

        $campaigns = Campaign::all();

        foreach ($campaigns as $campaign) {
            Prize::insert([
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Low 1',
                    'segment' => 'low',
                    'weight' => '25.00',
                    'daily_limit' => 50,
                    'image' => '/assets/1.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Low 2',
                    'segment' => 'low',
                    'weight' => '25.00',
                    'daily_limit' => 50,
                    'image' => '/assets/2.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Low 3',
                    'segment' => 'low',
                    'weight' => '50.00',
                    'daily_limit' => null,
                    'image' => '/assets/3.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Med 1',
                    'segment' => 'med',
                    'weight' => '25.00',
                    'daily_limit' => 30,
                    'image' => '/assets/4.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Med 2',
                    'segment' => 'med',
                    'weight' => '25.00',
                    'daily_limit' => 30,
                    'image' => '/assets/5.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'Med 3',
                    'segment' => 'med',
                    'weight' => '50.00',
                    'daily_limit' => null,
                    'image' => '/assets/6.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'High 1',
                    'segment' => 'high',
                    'weight' => '25.00',
                    'daily_limit' => 5,
                    'image' => '/assets/7.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'High 2',
                    'segment' => 'high',
                    'weight' => '25.00',
                    'daily_limit' => 5,
                    'image' => '/assets/1.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'campaign_id' => $campaign->id,
                    'name' => 'High 3',
                    'segment' => 'high',
                    'weight' => '50.00',
                    'daily_limit' => null,
                    'image' => '/assets/2.png',
                    'starts_at' => now()->subDays(10)->startOfDay(),
                    'ends_at' => now()->addDays(7)->endOfDay(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }
}
