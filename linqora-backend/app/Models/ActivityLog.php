<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_id',
        'action',
        'target',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    // ─── Helper statique ────────────────────────────────────────────────────────

    /**
     * Raccourci pour écrire une entrée depuis n'importe quel contrôleur.
     *
     * Exemple :
     *   ActivityLog::record($user->id, $event->id, 's\'est inscrit', $event->title);
     */
    public static function record(
        ?int $userId,
        ?int $eventId,
        string $action,
        ?string $target = null,
        array $meta = []
    ): self {
        return self::create([
            'user_id'  => $userId,
            'event_id' => $eventId,
            'action'   => $action,
            'target'   => $target,
            'meta'     => $meta ?: null,
        ]);
    }
}
