<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class DocumentChunk extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'document_id', 'position', 'content'];
}