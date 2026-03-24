<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'industry',
        'email',
        'website',
        'plan',
        'status',
    ];

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class);
    }

    public function webhooks()
    {
        return $this->hasMany(Webhook::class);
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
