<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'organisation',
        'job_title',
        'role',
        'ticket_type',
        'status',
        'qr_code',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    // ─── Hooks ──────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (Registration $registration) {
            // Génère un QR code unique à la création
            if (empty($registration->qr_code)) {
                $registration->qr_code = Str::uuid()->toString();
            }
        });
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ─── Accessors ──────────────────────────────────────────────────────────────

    /** Nom complet affiché dans les tableaux */
    public function getNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /** Compatibilité avec le front qui lit p.name, p.org, p.status */
    public function getOrgAttribute(): string
    {
        return $this->organisation ?? '';
    }
}
