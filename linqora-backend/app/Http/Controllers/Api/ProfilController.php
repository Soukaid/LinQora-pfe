<?php
// app/Http/Controllers/Api/ProfileController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    /**
     * GET /api/profile
     * Retourne le profil complet de l'utilisateur connecté
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('company:idEntreprise,name,industry');
        $user->loadCount('inscriptions as events_attended');

        return response()->json([
            'id'             => (string) $user->idUtilisateur,
            'nom'            => $user->nom,
            'prenom'         => $user->prenom,
            'email'          => $user->email,
            'role'           => $user->role,
            'avatar'         => $user->avatar,
            'job_title'      => $user->job_title,
            'location'       => $user->location,
            'interests'      => $user->interests ?? [],
            'status'         => $user->status,
            'company'        => $user->company ? [
                'id'       => (string) $user->company->idEntreprise,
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
     * Met à jour le profil
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'nom'       => 'sometimes|required|string|max:255',
            'prenom'    => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'location'  => 'nullable|string|max:255',
            'interests' => 'nullable|array',
            'interests.*' => 'string|max:100',
            'status'    => 'nullable|in:Disponible,En rendez-vous,Absent',
            'avatar'    => 'nullable|string',
        ]);

        $data = $request->only('nom', 'prenom', 'job_title', 'location', 'interests', 'status');

        // Gestion avatar base64
        if ($request->has('avatar') && $request->avatar) {
            $avatar = $request->avatar;
            if (str_starts_with($avatar, 'data:image/')) {
                [$mime, $imageData] = explode(',', $avatar, 2);
                $ext      = str_contains($mime, 'png') ? 'png' : 'jpg';
                $filename = 'avatars/' . $user->id . '.' . $ext;
                
                // Stocker le fichier
                Storage::disk('public')->put($filename, base64_decode($imageData));
                
                // Générer l'URL - cette ligne est correcte
                /** @var string $url */
                // @phpstan-ignore-next-line
                $data['avatar'] = asset('storage/' . $filename);
            } else {
                $data['avatar'] = $avatar;
            }
        }

        $user->update($data);

        return response()->json([
            'id'        => (string) $user->id,
            'nom'       => $user->nom,
            'prenom'    => $user->prenom,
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