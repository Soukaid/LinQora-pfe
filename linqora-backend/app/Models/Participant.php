<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Participant extends Model
{
    use HasFactory;

    protected $table = 'participants';
    protected $primaryKey = 'idParticipant';

    protected $fillable = ['idUtilisateur', 'organisation'];

    public function user()
    {
        return $this->belongsTo(User::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function inscriptions()
    {
        return $this->hasMany(Inscription::class, 'idParticipant', 'idParticipant');
    }

    public function profilNetworking()
    {
        return $this->hasOne(ProfilNetworking::class, 'idParticipant', 'idParticipant');
    }
}
