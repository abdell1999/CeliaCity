<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $this->authenticatedUser($request);

        return Inertia::render('Profile/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarPath' => $user->avatar_path,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->id)],
        ]);

        $name = is_string($validated['name'] ?? null) ? $validated['name'] : '';
        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';

        $user->fill([
            'name' => $name,
            'email' => $email,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Perfil actualizado correctamente.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $password = is_string($validated['password'] ?? null) ? $validated['password'] : '';

        $user->password = $password;
        $user->save();

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Contraseña actualizada correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
