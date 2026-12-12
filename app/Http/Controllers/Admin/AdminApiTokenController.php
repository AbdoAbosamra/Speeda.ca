<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Admin › API tokens: read-only keys for /api/v1 (n8n now, the app later).
 * A token is shown once, when made; revoking it stops it at once.
 */
class AdminApiTokenController extends Controller
{
    public function index(): View
    {
        return view('admin.api-tokens.index', [
            'tokens' => PersonalAccessToken::with('tokenable')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:60']]);

        $token = $request->user()->createToken($validated['name'], ['read']);

        return redirect()->route('admin.api-tokens.index')->with('new_token', $token->plainTextToken);
    }

    public function destroy(PersonalAccessToken $token): RedirectResponse
    {
        $token->delete();

        return redirect()->route('admin.api-tokens.index')->with('success', 'Token revoked.');
    }
}
