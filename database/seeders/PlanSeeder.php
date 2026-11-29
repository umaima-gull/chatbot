<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Ye limits sirf placeholder hain, asli numbers sir se poochne hain
        $plans = [
            ['name' => 'Free Trial', 'slug' => 'free-trial', 'max_team_members' => 3,  'max_knowledge_sources' => 10,  'max_monthly_conversations' => 100],
            ['name' => 'Starter',    'slug' => 'starter',    'max_team_members' => 5,  'max_knowledge_sources' => 50,  'max_monthly_conversations' => 1000],
            ['name' => 'Growth',     'slug' => 'growth',     'max_team_members' => 15, 'max_knowledge_sources' => 200, 'max_monthly_conversations' => 10000],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}