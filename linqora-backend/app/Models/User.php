<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'utilisateurs';
    protected $primaryKey = 'idUtilisateur';

    protected $fillable = [
        'idEntreprise',
        'nom',
        'prenom',
        'email',
        'password',
        'telephone',
        'cin',
        'dateNaissance',
        'ville',
        'adresse',
        'photo',
        'role',
        'avatar',
        'job_title',
        'location',
        'interests',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'interests'         => 'array',
            'dateNaissance'     => 'date',
        ];
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class, 'idEntreprise', 'idEntreprise');
    }

    public function createdEvents()
    {
        return $this->hasMany(Event::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function participant()
    {
        return $this->hasOne(Participant::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function speaker()
    {
        return $this->hasOne(Speaker::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function inscriptions()
    {
        return $this->hasMany(Inscription::class, 'idUtilisateur', 'idUtilisateur');
    }

    /** Événements auxquels cet utilisateur est inscrit */
    public function events()
    {
        return $this->belongsToMany(Event::class, 'inscriptions', 'idUtilisateur', 'idEvenement')
            ->withPivot(['status', 'role', 'ticket_type', 'codeQr', 'checked_in_at'])
            ->withTimestamps();
    }

    public function notifications()
    {
        return $this->hasMany(NotificationMld::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function roles()
    {
        return $this->belongsToMany(RoleMld::class, 'utilisateur_role', 'idUtilisateur', 'idRole');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'idUtilisateur', 'idUtilisateur');
    }

    // ─── Helpers de rôle ────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool   { return $this->role === 'SUPER_ADMIN'; }
    public function isCompanyAdmin(): bool { return $this->role === 'COMPANY_ADMIN'; }
    public function isEventManager(): bool { return $this->role === 'EVENT_MANAGER'; }
    public function isScanOperator(): bool { return $this->role === 'SCAN_OPERATOR'; }
    public function isParticipant(): bool  { return $this->role === 'PARTICIPANT'; }
}
