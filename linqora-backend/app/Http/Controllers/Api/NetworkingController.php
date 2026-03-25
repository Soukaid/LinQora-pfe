<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MeetingRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NetworkingController extends Controller
{
    /**
     * GET /api/networking/participants
     */
    public function participants(Request $request): JsonResponse
    {
        $me = $request->user();

        $users = User::with('company')
            ->where('id', '!=', $me->id)
            ->when($request->search, fn($q, $s) =>
                $q->where(fn($sub) =>
                    $sub->where('nom', 'like', "%{$s}%")
                        ->orWhere('prenom', 'like', "%{$s}%")
                        ->orWhere('job_title', 'like', "%{$s}%")
                )
            )
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->withCount('inscriptions as events_count')
            ->get();

        return response()->json($users->map(fn($u) => $this->formatNetworkUser($u)));
    }

    /**
     * GET /api/networking/meetings
     */
    public function meetings(Request $request): JsonResponse
    {
        $me = $request->user()->id;

        $meetings = MeetingRequest::where('sender_id', $me)
            ->orWhere('receiver_id', $me)
            ->with(['sender:id,nom,prenom,avatar', 'receiver:id,nom,prenom,avatar'])
            ->latest()
            ->get();

        return response()->json($meetings);
    }

    /**
     * POST /api/networking/meetings
     */
    public function requestMeeting(Request $request): JsonResponse
    {
        $request->validate([
            'receiver_id' => 'required|exists:utilisateurs,id',
            'date'        => 'required|date|after:now',
            'message'     => 'nullable|string|max:500',
        ]);

        $meeting = MeetingRequest::create([
            'sender_id'   => $request->user()->id,
            'receiver_id' => $request->receiver_id,
            'scheduled_at' => $request->date,
            'message'     => $request->message,
            'status'      => 'En attente',
        ]);

        return response()->json($meeting, 201);
    }

    private function formatNetworkUser(User $u): array
    {
        return [
            'id'             => (string) $u->id,
            'nom'            => $u->nom,
            'prenom'         => $u->prenom,
            'email'          => $u->email,
            'role'           => $u->role,
            'avatar'         => $u->avatar,
            'job_title'      => $u->job_title,
            'interests'      => $u->interests ?? [],
            'status'         => $u->status,
            'events_attended' => $u->events_count,
            'company'        => $u->company ? [
                'id'   => (string) $u->company->id,
                'name' => $u->company->name,
            ] : null,
        ];
    }
}
