<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\DocumentSequence;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected DocumentNumberService $docNumber
    ) {}

    public function users(): View
    {
        $users = User::orderBy('role')->orderBy('name')->get();
        $roles = User::ROLES;

        return view('settings.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:Admin,Manager,Gudang,Produksi,Sales,Finance',
            'department' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'department' => $data['department'] ?? $data['role'],
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
        ]);

        ActivityLogger::log('Pengaturan', 'Tambah Pengguna', "Pengguna {$user->name} ({$user->role}) ditambahkan.");

        return back()->with('toast_success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => 'required|in:Admin,Manager,Gudang,Produksi,Sales,Finance',
            'is_active' => 'nullable|boolean',
        ]);

        $user->update([
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log('Pengaturan', 'Ubah Role', "Role {$user->name} diubah menjadi {$user->role}.");

        return back()->with('toast_success', "Akses pengguna {$user->name} berhasil diperbarui.");
    }

    public function company(): View
    {
        $this->docNumber->ensureDefaults();
        $company = CompanySetting::current();
        $sequences = DocumentSequence::orderBy('code')->get();

        return view('settings.company', compact('company', 'sequences'));
    }

    public function updateCompany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:140',
            'tagline' => 'nullable|string|max:180',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:120',
            'website' => 'nullable|string|max:120',
            'npwp' => 'nullable|string|max:50',
            'default_tax_rate' => 'required|numeric|min:0|max:25',
            'bank_info' => 'nullable|string|max:240',
        ]);

        CompanySetting::current()->update($data);
        ActivityLogger::log('Pengaturan', 'Ubah Profil Perusahaan', 'Profil perusahaan & tarif PPN diperbarui.');

        return back()->with('toast_success', 'Profil perusahaan berhasil disimpan.');
    }

    public function updateSequence(Request $request, DocumentSequence $sequence): RedirectResponse
    {
        $data = $request->validate([
            'prefix' => 'required|string|max:20',
            'padding' => 'required|integer|min:3|max:6',
            'include_period' => 'nullable|boolean',
        ]);

        $sequence->update([
            'prefix' => strtoupper($data['prefix']),
            'padding' => $data['padding'],
            'include_period' => $request->boolean('include_period'),
        ]);

        ActivityLogger::log('Pengaturan', 'Ubah Penomoran', "Format nomor {$sequence->name} diperbarui menjadi {$sequence->previewNext()}.");

        return back()->with('toast_success', "Format penomoran {$sequence->name} berhasil diperbarui.");
    }

    public function activityLogs(Request $request): View
    {
        $query = ActivityLog::with('user')->latest();
        if ($module = $request->query('module')) {
            $query->where('module', $module);
        }
        $logs = $query->paginate(20)->withQueryString();
        $modules = ActivityLog::distinct()->pluck('module')->sort()->values();

        return view('settings.activity-logs', compact('logs', 'modules', 'module'));
    }
}
