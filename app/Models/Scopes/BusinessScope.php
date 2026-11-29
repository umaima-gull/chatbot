<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BusinessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        // Super Admin ka business_id null hota hai, wo sab dekh sakta hai
        if ($user && $user->business_id) {
            $builder->where($model->getTable() . '.business_id', $user->business_id);
        }
    }
}