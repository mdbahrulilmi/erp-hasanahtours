<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function index(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // $defaultRoute = match (true) {
        //     $user->hasRole('Admin') =
        //     $user->hasRole('Direktur') => 'dashboard.eksekutif',
        //     $user->hasRole('Keuangan') => 'pembayaran.index',
        //     $user->hasRole('Produksi') => 'pengajuan.antrean',
        //     $user->hasRole('Marketing') => 'katalog.index',
        //     $user->hasRole('Petugas Saudi') => 'saudi.grup.index',
        //     default => 'dashboard',
        // };

        // if (routeExists($defaultRoute)) {
        //     return redirect()->intended(route($defaultRoute));
        // }

        return redirect()->intended('/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
