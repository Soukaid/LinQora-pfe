<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $table = 'entreprises';
    protected $primaryKey = 'idEntreprise';

    protected $fillable = [
        'name',
        'logo',
        'industry',
        'secteurActivite',
        'email',
        'website',
        'siteWeb',
        'plan',
        'pays',
        'ville',
        'status',
    ];

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function users()
    {
        return $this->hasMany(User::class, 'idEntreprise', 'idEntreprise');
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'idEntreprise', 'idEntreprise');
    }

    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class, 'company_id', 'idEntreprise');
    }

    public function webhooks()
    {
        return $this->hasMany(Webhook::class, 'company_id', 'idEntreprise');
    }

    // ─── Accessors ──────────────────────────────────────────────────────────────

    /** Nombre total d'événements (pour les cartes Companies) */
    public function getEventsCountAttribute(): int
    {
        return $this->events()->count();
    }

    /** Nombre total de membres (pour les cartes Companies) */
    public function getUsersCountAttribute(): int
    {
        return $this->users()->count();
    }
}
