<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * GET /api/settings
     */
    public function index(Request $request): JsonResponse
    {
        $user    = $request->user();
        $company = $user->company()->with('users:id,company_id,nom,prenom,email,role,avatar')->first();

        // En mode démo, on simule des données si non existantes
        $apiKey   = ApiKey::where('company_id', $user->company_id)->latest()->first();
        $webhooks = Webhook::where('company_id', $user->company_id)->get();

        return response()->json([
            'company' => $company ? [
                'id'       => (string) $company->id,
                'nom'      => $company->name,
                'secteurActivite' => $company->secteurActivite,
                'email'    => $company->email,
                'siteWeb'  => $company->siteWeb,
                'plan'     => $company->plan,
                'status'   => $company->status,
                'logo'     => $company->logo,
            ] : null,
            'team' => $company?->users->map(fn($u) => [
                'id'     => (string) $u->id,
                'nom'    => $u->nom,
                'prenom' => $u->prenom,
                'email'  => $u->email,
                'role'   => $u->role,
                'avatar' => $u->avatar,
            ]) ?? [],
            'api_key'  => $apiKey?->key ?? 'sk_live_' . bin2hex(random_bytes(16)),
            'webhooks' => $webhooks->map(fn($w) => [
                'id'     => $w->id,
                'url'    => $w->url,
                'active' => $w->active,
            ]),
        ]);
    }

    /**
     * PUT /api/settings
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCompanyAdmin() || $user->isSuperAdmin(), 403);

        $request->validate([
            'nom'             => 'sometimes|required|string|max:255',
            'secteurActivite' => 'nullable|string|max:255',
            'email'           => 'nullable|email',
            'siteWeb'         => 'nullable|string',
        ]);

        if ($user->company) {
            $user->company->update([
                'name'            => $request->nom ?? $user->company->name,
                'secteurActivite' => $request->secteurActivite ?? $user->company->secteurActivite,
                'email'           => $request->email ?? $user->company->email,
                'siteWeb'         => $request->siteWeb ?? $user->company->siteWeb,
            ]);
        }

        return response()->json(['message' => 'Paramètres mis à jour.']);
    }
}
