<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public static function record(string $action, ?Application $application = null, array $details = [], string $actor = 'user'): self
    {
        return static::create([
            'application_id' => $application?->id,
            'user_id' => $actor === 'user' ? auth()->id() : null,
            'actor' => $actor,
            'action' => $action,
            'details' => $details ?: null,
        ]);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
