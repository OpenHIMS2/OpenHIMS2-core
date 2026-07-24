<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect($this->homeFor(Auth::user()));
        }

        return view('auth.login');
    }

    /** Where a signed-in user belongs, by role. Unit admins go to their unit's
     *  clinical home like other users; user management is reached from there. */
    private function homeFor($user): string
    {
        return $user->isAdmin() ? route('admin.dashboard') : route('clinical.dashboard');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->withInput();
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Unit admins land on their unit's home like any clinical user; user
        // management is an extra reached from the app launcher. With no view
        // assigned, they still have somewhere to go — the user list.
        // Views owned by a disabled module don't count — landing a user
        // directly on a switched-off page would dead-end them.
        $assignedViews = $user->views()
            ->with('viewTemplate.unitTemplate.module')
            ->get()
            ->filter(fn ($view) => $view->viewTemplate?->unitTemplate?->isAvailable() ?? true)
            ->values();

        if ($assignedViews->isEmpty()) {
            if ($user->isUnitAdmin()) {
                return redirect()->route('unit-admin.users.index');
            }

            Auth::logout();
            return back()->withErrors(['email' => 'No clinical view is assigned to your account. Contact your administrator.'])->withInput();
        }

        if ($assignedViews->count() === 1) {
            return redirect()->route('clinical.show', $assignedViews->first()->id);
        }

        return redirect()->route('clinical.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
