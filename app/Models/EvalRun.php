<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvalRun extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['results' => 'array', 'finished_at' => 'datetime'];
    }
}
