<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Check extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['confidence' => 'float'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
