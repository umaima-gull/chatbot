<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'ticket_id', 'user_id', 'body'];
}