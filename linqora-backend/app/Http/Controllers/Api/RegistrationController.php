<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Inscription;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Mail\RegistrationBadgeMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class RegistrationController extends Controller
{
    /**
     * GET /api/participants
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Inscription::with(['event:idEvenement,title', 'user:idUtilisateur,nom,prenom,email'])
            ->when(! $user->isSuperAdmin(), fn($q) =>
                $q->whereHas('event', fn($q2) =>
                    $q2->where('idEntreprise', $user->idEntreprise)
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
            ->when($request->event_id, fn($q, $id) => $q->where('idEvenement', $id))
            ->when($request->status,   fn($q, $s)  => $q->where('status', $s))
            ->latest();

        $participants = $query->paginate(50);

        return response()->json([
            'data' => $participants->map(fn($r) => $this->formatParticipant($r)),
            'meta' => [
                'total'        => $participants->total(),
                'current_page' => $participants->currentPage(),
                'last_page'    => $participants->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/events/{event}/register
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        abort_if($event->status !== 'Publié', 422, 'Cet événement n\'est pas ouvert aux inscriptions.');

        $currentCount = $event->inscriptions()->count();
        abort_if($currentCount >= $event->capacity, 422, 'Cet événement est complet.');

        $validated = $request->validate([
            'first_name'   => 'required|string|max:100',
            'last_name'    => 'required|string|max:100',
            'email'        => 'required|email',
            'organisation' => 'nullable|string|max:255',
            'job_title'    => 'nullable|string|max:255',
        ]);

        $existing = Inscription::where('idEvenement', $event->idEvenement)
            ->where('email', $validated['email'])
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Vous êtes déjà inscrit à cet événement.'], 409);
        }

        $user = User::where('email', $validated['email'])->first();
        
        $participant = null;
        if ($user) {
            $participant = Participant::firstOrCreate(
                ['idUtilisateur' => $user->idUtilisateur],
                ['organisation' => $validated['organisation'] ?? null]
            );
        }

        $inscription = Inscription::create([
            'idEvenement'     => $event->idEvenement,
            'idUtilisateur'   => $user?->idUtilisateur,
            'idParticipant'   => $participant?->idParticipant,
            'first_name'      => $validated['first_name'],
            'last_name'       => $validated['last_name'],
            'email'           => $validated['email'],
            'organisation'    => $validated['organisation'],
            'job_title'       => $validated['job_title'],
            'status'          => 'En attente',
            'ticket_type'     => 'Standard',
            'dateInscr'       => now(),
            'codeQr'          => Str::uuid()->toString(),
        ]);

        ActivityLog::record($user?->idUtilisateur, $event->idEvenement, "s'est inscrit", $event->title);

        try {
            Mail::to($inscription->email)->send(new RegistrationBadgeMail($inscription));
        } catch (\Exception $e) {
            Log::error("Erreur envoi email badge: " . $e->getMessage());
        }

        return response()->json([
            'message'  => 'Inscription confirmée !',
            'qr_code'  => $inscription->codeQr,
        ], 201);
    }

    /**
     * POST /api/participants/{registration}/checkin
     */
    public function checkIn(Inscription $registration): JsonResponse
    {
        $registration->update([
            'status' => 'Présent',
            'checked_in_at' => now(),
            'presentGlobal' => true
        ]);

        return response()->json(['message' => 'Présence validée.']);
    }

    /**
     * POST /api/scan
     */
    public function scan(Request $request): JsonResponse
    {
        $request->validate(['qr_code' => 'required|string']);

        $registration = Inscription::where('codeQr', $request->qr_code)
            ->with('event:idEvenement,title')
            ->first();

        if (!$registration) {
            return response()->json(['message' => 'Badge non valide.'], 404);
        }

        if ($registration->status === 'Présent') {
            return response()->json([
                'message' => 'Ce participant a déjà été scanné.',
                'participant' => $registration->first_name . ' ' . $registration->last_name,
                'event' => $registration->event->title
            ], 409);
        }

        $registration->update([
            'status' => 'Présent',
            'checked_in_at' => now(),
            'presentGlobal' => true
        ]);

        return response()->json([
            'message' => 'Entrée validée avec succès !',
            'participant' => $registration->first_name . ' ' . $registration->last_name,
            'event' => $registration->event->title
        ]);
    }

    /**
     * GET /api/my-tickets
     */
    public function myTickets(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = Inscription::where('idUtilisateur', $user->idUtilisateur)
            ->with('event:idEvenement,title,dateDebut,location,image')
            ->latest()
            ->get();

        return response()->json($tickets);
    }

    /**
     * DELETE /api/participants/{registration}
     */
    public function destroy(Inscription $registration): JsonResponse
    {
        $registration->delete();
        return response()->json(['message' => 'Inscription supprimée.']);
    }

    private function formatParticipant(Inscription $r): array
    {
        return [
            'id'           => (string) $r->idInscription,
            'first_name'   => $r->first_name,
            'last_name'    => $r->last_name,
            'email'        => $r->email,
            'organisation' => $r->organisation,
            'job_title'    => $r->job_title,
            'event'        => $r->event->title ?? 'N/A',
            'status'       => $r->status,
            'role'         => $r->role,
            'ticket_type'  => $r->ticket_type,
            'aPaye'        => $r->aPaye,
            'presentGlobal'=> $r->presentGlobal,
            'dateInscr'    => $r->dateInscr?->toIso8601String(),
        ];
    }
}
