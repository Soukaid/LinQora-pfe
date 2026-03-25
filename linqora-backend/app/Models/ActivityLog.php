<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'idUtilisateur',
        'idEvenement',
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
        return $this->belongsTo(User::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'idEvenement', 'idEvenement');
    }

    // ─── Helper statique ────────────────────────────────────────────────────────

    /**
     * Raccourci pour écrire une entrée depuis n'importe quel contrôleur.
     */
    public static function record(
        ?int $userId,
        ?int $eventId,
        string $action,
        ?string $target = null,
        array $meta = []
    ): self {
        return self::create([
            'idUtilisateur' => $userId,
            'idEvenement'   => $eventId,
            'action'        => $action,
            'target'        => $target,
            'meta'          => $meta ?: null,
        ]);
    }
}
