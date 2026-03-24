<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Message;
use App\Models\MeetingRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NetworkingController extends Controller
{
    /**
     * GET /api/networking/participants
     *
     * Liste des participants disponibles pour le networking (Networking.jsx).
     * Payload attendu :
     *   { id, name, role, company, sector, interests, avatar, status, eventsCount }
     *
     * Filtres : ?search=  ?sector=  ?status=
     */
    public function participants(Request $request): JsonResponse
    {
        $me = $request->user();

        $users = User::where('id', '!=', $me->id)
            ->when($request->search, fn($q, $s) =>
                $q->where(fn($sub) =>
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('job_title', 'like', "%{$s}%")
                )
            )
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->withCount('registrations as events_count')
            ->get();

        return response()->json($users->map(fn($u) => $this->formatNetworkUser($u)));
    }

    // ─── Messages (ChatDialog.jsx) ───────────────────────────────────────────

    /**
     * GET /api/networking/messages/{userId}
     *
     * Conversation entre l'utilisateur connecté et {userId}.
     */
    public function messages(Request $request, int $userId): JsonResponse
    {
        $me = $request->user()->id;

        $messages = Message::where(fn($q) =>
                $q->where('sender_id', $me)->where('receiver_id', $userId)
            )
            ->orWhere(fn($q) =>
                $q->where('sender_id', $userId)->where('receiver_id', $me)
            )
            ->with(['sender:id,name,avatar'])
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'        => $m->id,
                'content'   => $m->content,
                'sender_id' => (string) $m->sender_id,
                'name'      => $m->sender?->name,
                'time'      => $m->created_at->format('H:i'),
                'mine'      => $m->sender_id === $me,
            ]);

        // Marque les messages reçus comme lus
        Message::where('sender_id', $userId)
            ->where('receiver_id', $me)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json($messages);
    }

    /**
     * POST /api/networking/messages
     *
     * Envoie un message.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'content'     => 'required|string|max:2000',
        ]);

        $message = Message::create([
            'sender_id'   => $request->user()->id,
            'receiver_id' => $request->receiver_id,
            'content'     => $request->content,
        ]);

        $message->load('sender:id,name,avatar');

        return response()->json([
            'id'        => $message->id,
            'content'   => $message->content,
            'sender_id' => (string) $message->sender_id,
            'name'      => $message->sender?->name,
            'time'      => $message->created_at->format('H:i'),
            'mine'      => true,
        ], 201);
    }

    // ─── Meeting Requests (MeetingRequestDialog.jsx) ─────────────────────────

    /**
     * GET /api/networking/meetings
     *
     * Rendez-vous de l'utilisateur connecté (envoyés + reçus).
     */
    public function meetings(Request $request): JsonResponse
    {
        $me = $request->user()->id;

        $meetings = MeetingRequest::where('requester_id', $me)
            ->orWhere('recipient_id', $me)
            ->with([
                'requester:id,name,avatar,job_title',
                'recipient:id,name,avatar,job_title',
                'event:id,title',
            ])
            ->orderBy('proposed_at')
            ->get()
            ->map(fn($m) => $this->formatMeeting($m, $me));

        return response()->json($meetings);
    }

    /**
     * POST /api/networking/meetings
     *
     * Crée une demande de RDV.
     */
    public function requestMeeting(Request $request): JsonResponse
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'event_id'     => 'nullable|exists:events,id',
            'proposed_at'  => 'required|date',
            'location'     => 'nullable|string|max:255',
            'message'      => 'nullable|string|max:1000',
        ]);

        $meeting = MeetingRequest::create([
            'requester_id' => $request->user()->id,
            'recipient_id' => $request->recipient_id,
            'event_id'     => $request->event_id,
            'proposed_at'  => $request->proposed_at,
            'location'     => $request->location,
            'message'      => $request->message,
        ]);

        $meeting->load('requester:id,name', 'recipient:id,name', 'event:id,title');

        ActivityLog::record(
            $request->user()->id,
            $request->event_id,
            'a demandé un RDV',
            $meeting->recipient?->name
        );

        return response()->json($this->formatMeeting($meeting, $request->user()->id), 201);
    }

    /**
     * PATCH /api/networking/meetings/{meeting}
     *
     * Accepte ou refuse une demande de RDV.
     * Body : { status: "accepted" | "declined" }
     */
    public function updateMeeting(Request $request, MeetingRequest $meeting): JsonResponse
    {
        abort_if($meeting->recipient_id !== $request->user()->id, 403, 'Accès refusé.');

        $request->validate(['status' => 'required|in:accepted,declined']);

        $meeting->update(['status' => $request->status]);

        return response()->json($this->formatMeeting($meeting->fresh(['requester', 'recipient', 'event']), $request->user()->id));
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function formatNetworkUser(User $u): array
    {
        return [
            'id'          => (string) $u->id,
            'name'        => $u->name,
            'role'        => $u->job_title ?? $u->role,
            'company'     => $u->company?->name ?? '',
            'sector'      => $u->company?->industry ?? '',
            'interests'   => $u->interests ?? [],
            'avatar'      => $u->avatar,
            'status'      => $u->status,
            'eventsCount' => $u->events_count ?? 0,
        ];
    }

    private function formatMeeting(MeetingRequest $m, int $myId): array
    {
        return [
            'id'          => $m->id,
            'status'      => $m->status,
            'proposed_at' => $m->proposed_at?->toIso8601String(),
            'location'    => $m->location,
            'message'     => $m->message,
            'event'       => $m->event ? ['id' => $m->event->id, 'title' => $m->event->title] : null,
            'requester'   => [
                'id'       => (string) $m->requester?->id,
                'name'     => $m->requester?->name,
                'avatar'   => $m->requester?->avatar,
                'job_title'=> $m->requester?->job_title,
            ],
            'recipient'   => [
                'id'       => (string) $m->recipient?->id,
                'name'     => $m->recipient?->name,
                'avatar'   => $m->recipient?->avatar,
                'job_title'=> $m->recipient?->job_title,
            ],
            'mine' => $m->requester_id === $myId,
        ];
    }
}
