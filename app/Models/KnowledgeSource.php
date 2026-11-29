<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeSource extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'chatbot_id', 'type', 'title', 'status', 'error'];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}