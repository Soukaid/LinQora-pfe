<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/login
     *
     * Retourne le token Sanctum + l'objet user attendu par le front :
     * { id, name, email, role, avatar }
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects.'],
            ]);
        }

        // Révoque les anciens tokens (session unique)
        $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->userPayload($user),
        ]);
    }

    /**
     * POST /api/register
     *
     * Inscription en 2 étapes côté front :
     *   step 1 → nom entreprise + email
     *   step 2 → nom admin + mot de passe
     *
     * Le front envoie tout en une seule requête finale.
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'email'        => 'required|email|unique:utilisateurs,email',
            'nom'          => 'required|string|max:255',
            'prenom'       => 'nullable|string|max:255',
            'password'     => 'required|string|min:8',
        ]);

        // Crée l'entreprise
        $company = Company::create([
            'name'   => $request->company_name,
            'email'  => $request->email,
            'plan'   => 'Starter',
            'status' => 'Actif',
        ]);

        // Crée l'administrateur de la nouvelle entreprise
        $user = User::create([
            'idEntreprise' => $company->idEntreprise,
            'nom'          => $request->nom,
            'prenom'       => $request->prenom,
            'email'        => $request->email,
            'password'     => $request->password, // cast 'hashed' dans le modèle
            'role'         => 'COMPANY_ADMIN',
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->userPayload($user),
        ], 201);
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    /**
     * GET /api/me
     *
     * Rechargé à chaque montage de l'app pour hydrater Redux auth.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    // ─── Payload normalisé attendu par le front ──────────────────────────────

    private function userPayload(User $user): array
    {
        return [
            'id'     => (string) $user->idUtilisateur,
            'nom'    => $user->nom,
            'prenom' => $user->prenom,
            'email'  => $user->email,
            'role'   => $user->role,
            'avatar' => $user->avatar,
        ];
    }
}
