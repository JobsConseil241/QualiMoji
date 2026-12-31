<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Middleware\ResolveTenant;
use App\Tenancy\Access;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if (!Auth::guard('web')->attempt($validated, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        $user = Auth::guard('web')->user();
        $refusal = match (true) {
            $user->is_active === false => 'Ce compte est désactivé.',
            $user->organization?->is_active === false => "L'espace de votre entreprise est suspendu.",
            default => null,
        };
        if ($refusal) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => [$refusal]]);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->forget(ResolveTenant::SESSION_KEY);
        }

        $user->update(['last_sign_in_at' => now()]);

        return response()->json([
            'user' => $this->profile($user),
        ]);
    }

    private function profile(User $user): array
    {
        $user->load('userRole', 'organization', 'branchAssignments.branch');

        return [
            ...$user->toArray(),
            'organization' => $user->tenant(),
            'permissions' => Access::permissions($user),
            'entered_tenant' => app(CurrentTenant::class)->isEntered(),
            'home' => Access::home($user),
        ];
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Déconnexion réussie']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
        ]);

        // In a real app, send password reset email here
        // For now, just return success
        return response()->json(['message' => 'Si un compte existe avec cet email, un lien de réinitialisation a été envoyé.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'nullable|string|max:255',
            'avatar_url' => 'nullable|string|url|max:2048',
        ]);

        $request->user()->update($validated);

        return response()->json(['user' => $this->profile($request->user()->fresh())]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return response()->json(['message' => 'Password updated successfully']);
    }
}
