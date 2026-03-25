<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $table = 'evenements';
    protected $primaryKey = 'idEvenement';

    protected $fillable = [
        'idEntreprise',
        'idUtilisateur',
        'title',
        'description',
        'dateDebut',
        'dateFin',
        'location',
        'capacity',
        'type',
        'mode',
        'status',
        'visibility',
        'image',
        'paquettePdf',
        'localisationGps',
        'lienStreaming',
        'materielRequis',
        'badge_color',
        'badge_orientation',
    ];

    protected function casts(): array
    {
        return [
            'dateDebut' => 'datetime',
            'dateFin'   => 'datetime',
            'capacity'  => 'integer',
        ];
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class, 'idEntreprise', 'idEntreprise');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function ateliers()
    {
        return $this->hasMany(Atelier::class, 'idEvenement', 'idEvenement')->orderBy('heureDebut');
    }

    public function inscriptions()
    {
        return $this->hasMany(Inscription::class, 'idEvenement', 'idEvenement');
    }

    /** Participants inscrits via la table pivot */
    public function participants()
    {
        return $this->belongsToMany(User::class, 'inscriptions', 'idEvenement', 'idUtilisateur')
            ->withPivot(['status', 'role', 'ticket_type', 'codeQr', 'checked_in_at', 'first_name', 'last_name', 'email', 'organisation', 'job_title'])
            ->withTimestamps();
    }

    public function notifications()
    {
        return $this->hasMany(NotificationMld::class, 'idEvenement', 'idEvenement');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'event_id', 'idEvenement');
    }

    // ─── Accessors ──────────────────────────────────────────────────────────────

    /** Nombre d'inscrits (tous statuts confondus) — utilisé par Dashboard & Events */
    public function getParticipantsCountAttribute(): int
    {
        return $this->inscriptions()->count();
    }

    /** Taux de remplissage en % */
    public function getFillRateAttribute(): int
    {
        if ($this->capacity === 0) return 0;
        return (int) round(($this->participants_count / $this->capacity) * 100);
    }
}
