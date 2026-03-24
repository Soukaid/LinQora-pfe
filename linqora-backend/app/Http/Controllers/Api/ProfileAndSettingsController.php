<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// ════════════════════════════════════════════════════════════════════════════
// ProfileController — page Profile.jsx
// ════════════════════════════════════════════════════════════════════════════

class ProfileController extends Controller
{
    /**
     * GET /api/profile
     *
     * Retourne le profil complet de l'utilisateur connecté.
     * Payload étendu vs /api/me (inclut interests, job_title, location, stats).
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('company:id,name,industry');
        $user->loadCount('registrations as events_attended');

        return response()->json([
            'id'             => (string) $user->id,
            'name'           => $user->name,
            'email'          => $user->email,
            'role'           => $user->role,
            'avatar'         => $user->avatar,
            'job_title'      => $user->job_title,
            'location'       => $user->location,
            'interests'      => $user->interests ?? [],
            'status'         => $user->status,
            'company'        => $user->company ? [
                'id'       => (string) $user->company->id,
                'name'     => $user->company->name,
                'industry' => $user->company->industry,
            ] : null,
            'stats' => [
                'events_attended' => $user->events_attended,
            ],
        ]);
    }

    /**
     * PUT /api/profile
     *
     * Met à jour le profil (handleSave dans Profile.jsx).
     * Correspond à updateUser dans le slice Redux.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'name'      => 'sometimes|required|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'location'  => 'nullable|string|max:255',
            'interests' => 'nullable|array',
            'interests.*' => 'string|max:100',
            'status'    => 'nullable|in:Disponible,En rendez-vous,Absent',
            'avatar'    => 'nullable|string', // base64 ou URL
        ]);

        $data = $request->only('name', 'job_title', 'location', 'interests', 'status');

        // Gestion avatar base64
        if ($request->has('avatar') && $request->avatar) {
            $avatar = $request->avatar;
            if (str_starts_with($avatar, 'data:image/')) {
                [$mime, $imageData] = explode(',', $avatar, 2);
                $ext      = str_contains($mime, 'png') ? 'png' : 'jpg';
                $filename = 'avatars/' . $user->id . '.' . $ext;
                Storage::disk('public')->put($filename, base64_decode($imageData));
                $data['avatar'] = Storage::disk('public')->url($filename);
            } else {
                $data['avatar'] = $avatar;
            }
        }

        $user->update($data);

        return response()->json([
            'id'        => (string) $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'role'      => $user->role,
            'avatar'    => $user->avatar,
            'job_title' => $user->job_title,
            'location'  => $user->location,
            'interests' => $user->interests ?? [],
            'status'    => $user->status,
        ]);
    }
}


// ════════════════════════════════════════════════════════════════════════════
// SettingsController — page Settings.jsx
// ════════════════════════════════════════════════════════════════════════════

class SettingsController extends Controller
{
    /**
     * GET /api/settings
     *
     * Retourne les paramètres de l'organisation de l'utilisateur connecté :
     *   organisation, team members, api_key, webhooks, plan, billing.
     */
    public function index(Request $request): JsonResponse
    {
        $user    = $request->user();
        $company = $user->company()->with('users:id,company_id,name,email,role,avatar')->first();

        $apiKey   = ApiKey::where('company_id', $user->company_id)->latest()->first();
        $webhooks = Webhook::where('company_id', $user->company_id)->get();

        return response()->json([
            'organisation' => $company ? [
                'id'       => (string) $company->id,
                'name'     => $company->name,
                'industry' => $company->industry,
                'email'    => $company->email,
                'website'  => $company->website,
                'plan'     => $company->plan,
                'status'   => $company->status,
            ] : null,
            'team' => $company?->users->map(fn($u) => [
                'id'     => (string) $u->id,
                'name'   => $u->name,
                'email'  => $u->email,
                'role'   => $u->role,
                'avatar' => $u->avatar,
            ]) ?? [],
            'api_key'  => $apiKey?->key,
            'webhooks' => $webhooks->map(fn($w) => [
                'id'     => $w->id,
                'url'    => $w->url,
                'events' => $w->events,
                'active' => $w->active,
            ]),
        ]);
    }

    /**
     * PUT /api/settings/organisation
     *
     * Sauvegarde les infos de l'organisation (handleSave).
     */
    public function updateOrganisation(Request $request): JsonResponse
    {
        $user    = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        $request->validate([
            'name'     => 'sometimes|required|string|max:255',
            'industry' => 'nullable|string|max:255',
            'email'    => 'nullable|email',
            'website'  => 'nullable|url',
        ]);

        $user->company->update(
            $request->only('name', 'industry', 'email', 'website')
        );

        return response()->json(['message' => 'Organisation mise à jour.']);
    }

    /**
     * POST /api/settings/api-key
     *
     * Génère une nouvelle clé API (handleGenerateKey).
     */
    public function generateApiKey(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        // Supprime l'ancienne clé
        ApiKey::where('company_id', $user->company_id)->delete();

        $apiKey = ApiKey::create(['company_id' => $user->company_id]);

        return response()->json(['api_key' => $apiKey->key]);
    }

    /**
     * POST /api/settings/webhooks
     *
     * Ajoute un endpoint webhook (handleAddEndpoint).
     */
    public function storeWebhook(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        $request->validate([
            'url'    => 'required|url',
            'events' => 'nullable|array',
        ]);

        $webhook = Webhook::create([
            'company_id' => $user->company_id,
            'url'        => $request->url,
            'events'     => $request->events ?? [],
            'active'     => true,
        ]);

        return response()->json(['id' => $webhook->id, 'url' => $webhook->url], 201);
    }

    /**
     * POST /api/settings/invite
     *
     * Invite un membre (handleInvite).
     * En production : envoi d'un email d'invitation via Laravel Notifications.
     */
    public function inviteMember(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        $request->validate(['email' => 'required|email']);

        // TODO: envoyer la notification d'invitation
        // Notification::route('mail', $request->email)->notify(new InviteMemberNotification($user->company));

        return response()->json(['message' => "Invitation envoyée à {$request->email}."]);
    }

    /**
     * PUT /api/settings/plan
     *
     * Change le plan de l'organisation (handleUpdatePlan).
     */
    public function updatePlan(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        $request->validate(['plan' => 'required|in:Starter,Pro,Enterprise']);

        $user->company->update(['plan' => $request->plan]);

        return response()->json(['message' => "Plan mis à jour : {$request->plan}."]);
    }
}
