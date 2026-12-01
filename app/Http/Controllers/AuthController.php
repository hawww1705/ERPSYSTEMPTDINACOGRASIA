<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $demoAccounts = [
            ['role' => 'Admin', 'name' => 'Ratna Dewi', 'email' => 'admin@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'Akses penuh seluruh 12 modul & pengaturan'],
            ['role' => 'Manager', 'name' => 'Hendra Wijaya', 'email' => 'manager@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'Dashboard eksekutif, approval & laporan'],
            ['role' => 'Produksi', 'name' => 'Siti Nurhaliza', 'email' => 'produksi@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'Formula BOM, Work Order & Quality Control'],
            ['role' => 'Gudang', 'name' => 'Bagus Pratama', 'email' => 'gudang@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'GRN, batch FEFO, mutasi & stock opname'],
            ['role' => 'Sales', 'name' => 'Clarissa Putri', 'email' => 'sales@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'Penawaran, SO, Surat Jalan & Mitra OEM'],
            ['role' => 'Finance', 'name' => 'Nadia Kusuma', 'email' => 'finance@dinacograsia.co.id', 'password' => 'dinaco123', 'desc' => 'Invoice PPN 11%, piutang, kas & laba rugi'],
        ];

        return view('auth.login', compact('demoAccounts'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            ActivityLogger::log('Autentikasi', 'Login', Auth::user()->name . ' masuk ke sistem ERP.');

            return redirect()->intended(route('dashboard'))
                ->with('toast_success', 'Selamat datang kembali, ' . Auth::user()->name . '!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            ActivityLogger::log('Autentikasi', 'Logout', Auth::user()->name . ' keluar dari sistem.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast_info', 'Anda telah keluar dari sistem.');
    }
}
