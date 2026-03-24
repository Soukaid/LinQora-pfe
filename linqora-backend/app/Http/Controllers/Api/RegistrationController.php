<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    /**
     * GET /api/participants
     *
     * Liste globale des participants (page Participants.jsx).
     * Filtres : ?search=  ?event_id=  ?status=
     *
     * Payload attendu par le tableau :
     *   { id, name, email, org, event, status, role }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Registration::with(['event:id,title', 'user:id,name,email'])
            ->when(! $user->isSuperAdmin(), fn($q) =>
                $q->whereHas('event', fn($q2) =>
                    $q2->where('company_id', $user->company_id)
                )
            )
            ->when($request->search, fn($q, $s) =>
                $q->where(fn($sub) =>
                    $sub->where('first_name', 'like', "%{$s}%")
                        ->orWhere('last_name', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")
                        ->orWhere('organisation', 'like', "%{$s}%")
                )
            )
            ->when($request->event_id, fn($q, $id) => $q->where('event_id', $id))
            ->when($request->status,   fn($q, $s)  => $q->where('status', $s))
            ->latest();

        return response()->json(
            $query->paginate(50)->through(fn($r) => $this->formatParticipant($r))
        );
    }

    /**
     * POST /api/events/{event}/register
     *
     * Inscription publique depuis RegistrationDialog.jsx / PublicEvent.jsx.
     * Ne nécessite pas d'authentification (route publique).
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        abort_if($event->status !== 'Publié', 422, 'Cet événement n\'est pas ouvert aux inscriptions.');

        $currentCount = $event->registrations()->count();
        abort_if($currentCount >= $event->capacity, 422, 'Cet événement est complet.');

        $request->validate([
            'first_name'   => 'required|string|max:100',
            'last_name'    => 'required|string|max:100',
            'email'        => 'required|email',
            'organisation' => 'nullable|string|max:255',
            'job_title'    => 'nullable|string|max:255',
        ]);

        // Vérifie si l'email est déjà inscrit à cet événement
        $existing = Registration::where('event_id', $event->id)
            ->where('email', $request->email)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Vous êtes déjà inscrit à cet événement.'], 409);
        }

        // Trouve (ou non) un compte utilisateur associé à cet email
        $user = \App\Models\User::where('email', $request->email)->first();

        $registration = Registration::create([
            'event_id'     => $event->id,
            'user_id'      => $user?->id,
            'first_name'   => $request->first_name,
            'last_name'    => $request->last_name,
            'email'        => $request->email,
            'organisation' => $request->organisation,
            'job_title'    => $request->job_title,
            'status'       => 'En attente',
            'ticket_type'  => 'Standard',
        ]);

        ActivityLog::record($user?->id, $event->id, "s'est inscrit", $event->title);

        return response()->json([
            'message'  => 'Inscription confirmée !',
            'qr_code'  => $registration->qr_code,
        ], 201);
    }

    /**
     * POST /api/scan
     *
     * Scan QR depuis Scan.jsx.
     * Body : { qr_code: "uuid" }
     *
     * Retourne le résultat attendu par processScanResult() :
     *   { name, type, status }
     */
    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $registration = Registration::with('event:id,title')
            ->where('qr_code', $request->qr_code)
            ->first();

        if (! $registration) {
            return response()->json(['status' => 'error', 'message' => 'Badge invalide.'], 404);
        }

        if ($registration->status === 'Présent') {
            return response()->json([
                'status'  => 'already',
                'message' => 'Déjà enregistré.',
                'name'    => $registration->name,
                'type'    => $registration->ticket_type,
            ]);
        }

        $registration->update([
            'status'        => 'Présent',
            'checked_in_at' => now(),
        ]);

        ActivityLog::record(
            $registration->user_id,
            $registration->event_id,
            'a scanné',
            $registration->event?->title
        );

        return response()->json([
            'status' => 'success',
            'name'   => $registration->name,
            'type'   => $registration->ticket_type,
        ]);
    }

    /**
     * POST /api/participants/{registration}/checkin
     *
     * Check-in manuel depuis le tableau Participants.jsx.
     */
    public function checkIn(Request $request, Registration $registration): JsonResponse
    {
        $this->authorizeRegistration($request->user(), $registration);

        $registration->update([
            'status'        => 'Présent',
            'checked_in_at' => now(),
        ]);

        ActivityLog::record(
            $registration->user_id,
            $registration->event_id,
            'a scanné',
            $registration->event?->title
        );

        return response()->json($this->formatParticipant($registration->fresh('event')));
    }

    /**
     * DELETE /api/participants/{registration}
     */
    public function destroy(Request $request, Registration $registration): JsonResponse
    {
        $this->authorizeRegistration($request->user(), $registration);
        $registration->delete();

        return response()->json(['message' => 'Participant supprimé.']);
    }

    /**
     * GET /api/my-tickets
     *
     * Tickets de l'utilisateur connecté (page MyTickets.jsx).
     */
    public function myTickets(Request $request): JsonResponse
    {
        $registrations = Registration::with('event')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($registrations->map(fn($r) => [
            'id'         => (string) $r->id,
            'qr_code'    => $r->qr_code,
            'status'     => $r->status,
            'ticket_type'=> $r->ticket_type,
            'event'      => [
                'id'       => (string) $r->event->id,
                'title'    => $r->event->title,
                'date'     => $r->event->date?->toIso8601String(),
                'location' => $r->event->location,
                'image'    => $r->event->image,
            ],
        ]));
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Payload normalisé pour le tableau Participants.jsx :
     *   { id, name, email, org, event, status, role }
     */
    private function formatParticipant(Registration $r): array
    {
        return [
            'id'     => (string) $r->id,
            'name'   => $r->name,
            'email'  => $r->email,
            'org'    => $r->organisation ?? '',
            'event'  => $r->event?->title ?? '',
            'status' => $r->status,
            'role'   => $r->role,
        ];
    }

    private function authorizeRegistration(\App\Models\User $user, Registration $registration): void
    {
        if ($user->isSuperAdmin()) return;
        $registration->loadMissing('event');
        if ($registration->event->company_id !== $user->company_id) {
            abort(403, 'Accès refusé.');
        }
    }
}
