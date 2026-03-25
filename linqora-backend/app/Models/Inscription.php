<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inscription extends Model
{
    use HasFactory;

    protected $table = 'inscriptions';
    protected $primaryKey = 'idInscription';

    protected $fillable = [
        'idEvenement',
        'idUtilisateur',
        'idParticipant',
        'first_name',
        'last_name',
        'email',
        'organisation',
        'job_title',
        'role',
        'ticket_type',
        'status',
        'codeQr',
        'checked_in_at',
        'dateInscr',
        'aPaye',
        'presentGlobal',
        'dateConfirmation',
    ];

    protected $casts = [
        'dateInscr'        => 'datetime',
        'dateConfirmation' => 'datetime',
        'checked_in_at'    => 'datetime',
        'aPaye'            => 'boolean',
        'presentGlobal'    => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'idEvenement', 'idEvenement');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class, 'idParticipant', 'idParticipant');
    }

    public function pointagesEv()
    {
        return $this->hasMany(PointageEv::class, 'idInscription', 'idInscription');
    }

    public function pointagesAtelier()
    {
        return $this->hasMany(PointageAtelier::class, 'idInscription', 'idInscription');
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class, 'idInscription', 'idInscription');
    }
}
