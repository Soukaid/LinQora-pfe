<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventSession extends Model
{
    use HasFactory;

    protected $table = 'event_sessions';

    protected $fillable = [
        'event_id',
        'title',
        'time',
        'room',
        'speaker',
    ];

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
