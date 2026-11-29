<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'max_team_members',
        'max_knowledge_sources', 'max_monthly_conversations', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];
}