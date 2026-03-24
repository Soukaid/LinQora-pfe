<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'created_by',
        'title',
        'description',
        'date',
        'location',
        'capacity',
        'type',
        'status',
        'visibility',
        'image',
        'badge_color',
        'badge_orientation',
    ];

    protected function casts(): array
    {
        return [
            'date'     => 'datetime',
            'capacity' => 'integer',
        ];
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sessions()
    {
        return $this->hasMany(EventSession::class)->orderBy('time');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    /** Participants inscrits via la table pivot */
    public function participants()
    {
        return $this->belongsToMany(User::class, 'registrations')
            ->withPivot(['status', 'role', 'ticket_type', 'qr_code', 'checked_in_at', 'first_name', 'last_name', 'email', 'organisation', 'job_title'])
            ->withTimestamps();
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ─── Accessors ──────────────────────────────────────────────────────────────

    /** Nombre d'inscrits (tous statuts confondus) — utilisé par Dashboard & Events */
    public function getParticipantsCountAttribute(): int
    {
        return $this->registrations()->count();
    }

    /** Taux de remplissage en % */
    public function getFillRateAttribute(): int
    {
        if ($this->capacity === 0) return 0;
        return (int) round(($this->participants_count / $this->capacity) * 100);
    }
}
