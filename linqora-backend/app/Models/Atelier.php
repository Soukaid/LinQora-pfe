<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Atelier extends Model
{
    use HasFactory;

    protected $table = 'ateliers';
    protected $primaryKey = 'idAtelier';

    protected $fillable = [
        'idEvenement',
        'title',
        'description',
        'categorie',
        'heureDebut',
        'heureFin',
        'salle',
        'capacite',
        'room',
        'time',
        'speaker',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'idEvenement', 'idEvenement');
    }

    public function speakers()
    {
        return $this->belongsToMany(Speaker::class, 'atelier_speaker', 'idAtelier', 'idSpeaker');
    }

    public function pointages()
    {
        return $this->hasMany(PointageAtelier::class, 'idAtelier', 'idAtelier');
    }
}
