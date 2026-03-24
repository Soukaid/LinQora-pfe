<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * GET /api/history
     *
     * Historique des actions pour la page History.jsx.
     * Filtres : ?event_id=  ?action=  ?search=
     *
     * Payload attendu :
     *   { id, user, action, target, time }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $logs = ActivityLog::with('user:id,name,avatar', 'event:id,title')
            ->when(! $user->isSuperAdmin(), fn($q) =>
                $q->whereHas('event', fn($q2) =>
                    $q2->where('company_id', $user->company_id)
                )->orWhereNull('event_id') // logs système sans événement
            )
            ->when($request->event_id, fn($q, $id) => $q->where('event_id', $id))
            ->when($request->action,   fn($q, $a)  => $q->where('action', $a))
            ->when($request->search,   fn($q, $s)  =>
                $q->where(fn($sub) =>
                    $sub->where('action', 'like', "%{$s}%")
                        ->orWhere('target', 'like', "%{$s}%")
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$s}%"))
                )
            )
            ->latest()
            ->paginate(50);

        return response()->json(
            $logs->through(fn($log) => [
                'id'     => $log->id,
                'user'   => $log->user?->name ?? 'Système',
                'avatar' => $log->user?->avatar,
                'action' => $log->action,
                'target' => $log->target,
                'time'   => $log->created_at->diffForHumans(),
                'date'   => $log->created_at->toIso8601String(),
            ])
        );
    }
}
