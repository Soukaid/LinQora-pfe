<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'password',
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
            'interests'         => 'array', // stocké en JSON, retourné en tableau
        ];
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function createdEvents()
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    /** Événements auxquels cet utilisateur est inscrit */
    public function events()
    {
        return $this->belongsToMany(Event::class, 'registrations')
            ->withPivot(['status', 'role', 'ticket_type', 'qr_code', 'checked_in_at'])
            ->withTimestamps();
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function sentMeetingRequests()
    {
        return $this->hasMany(MeetingRequest::class, 'requester_id');
    }

    public function receivedMeetingRequests()
    {
        return $this->hasMany(MeetingRequest::class, 'recipient_id');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ─── Helpers de rôle ────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool   { return $this->role === 'SUPER_ADMIN'; }
    public function isCompanyAdmin(): bool { return $this->role === 'COMPANY_ADMIN'; }
    public function isEventManager(): bool { return $this->role === 'EVENT_MANAGER'; }
    public function isScanOperator(): bool { return $this->role === 'SCAN_OPERATOR'; }
    public function isParticipant(): bool  { return $this->role === 'PARTICIPANT'; }
}
