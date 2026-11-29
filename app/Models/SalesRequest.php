<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesRequest extends Model
{
    protected $fillable = ['plan_id', 'name', 'email', 'phone', 'message', 'status'];
}