<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /**
     * GET /api/companies
     *
     * Réservé au SUPER_ADMIN (liste de toutes les entreprises).
     * Payload attendu par Companies.jsx :
     *   { id, name, industry, events, users, status, plan, email, website }
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $companies = Company::withCount(['events', 'users'])
            ->when($request->search, fn($q, $s) =>
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('industry', 'like', "%{$s}%")
            )
            ->latest()
            ->paginate(20);

        return response()->json(
            $companies->through(fn($c) => $this->formatCompany($c))
        );
    }

    /**
     * POST /api/companies
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $request->validate([
            'name'     => 'required|string|max:255',
            'industry' => 'nullable|string|max:255',
            'email'    => 'nullable|email',
            'website'  => 'nullable|url',
            'plan'     => 'required|in:Starter,Pro,Enterprise',
            'status'   => 'required|in:Actif,En attente,Suspendu',
        ]);

        $company = Company::create($request->only('name', 'industry', 'email', 'website', 'plan', 'status'));
        $company->loadCount(['events', 'users']);

        return response()->json($this->formatCompany($company), 201);
    }

    /**
     * GET /api/companies/{company}
     *
     * Détail utilisé par CompanyDetails.jsx.
     */
    public function show(Request $request, Company $company): JsonResponse
    {
        $this->authorizeCompany($request->user(), $company);

        $company->load(['users:id,company_id,name,email,role,avatar,created_at'])
                ->loadCount(['events', 'users']);

        return response()->json([
            ...$this->formatCompany($company),
            'members' => $company->users->map(fn($u) => [
                'id'         => (string) $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'role'       => $u->role,
                'avatar'     => $u->avatar,
                'created_at' => $u->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * PUT /api/companies/{company}
     */
    public function update(Request $request, Company $company): JsonResponse
    {
        $this->authorizeCompany($request->user(), $company);

        $request->validate([
            'name'     => 'sometimes|required|string|max:255',
            'industry' => 'nullable|string|max:255',
            'email'    => 'nullable|email',
            'website'  => 'nullable|url',
            'plan'     => 'sometimes|in:Starter,Pro,Enterprise',
            'status'   => 'sometimes|in:Actif,En attente,Suspendu',
        ]);

        $company->update($request->only('name', 'industry', 'email', 'website', 'plan', 'status'));
        $company->loadCount(['events', 'users']);

        return response()->json($this->formatCompany($company));
    }

    /**
     * DELETE /api/companies/{company}
     */
    public function destroy(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $company->delete();

        return response()->json(['message' => 'Entreprise supprimée.']);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function formatCompany(Company $c): array
    {
        return [
            'id'       => (string) $c->id,
            'name'     => $c->name,
            'industry' => $c->industry,
            'email'    => $c->email,
            'website'  => $c->website,
            'plan'     => $c->plan,
            'status'   => $c->status,
            'events'   => $c->events_count ?? 0,
            'users'    => $c->users_count ?? 0,
        ];
    }

    private function authorizeCompany(\App\Models\User $user, Company $company): void
    {
        if ($user->isSuperAdmin()) return;
        if ($user->company_id !== $company->id) abort(403, 'Accès refusé.');
    }
}
