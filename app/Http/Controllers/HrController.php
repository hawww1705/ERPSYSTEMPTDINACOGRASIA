<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrController extends Controller
{
    public function attendances(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $employees = Employee::where('is_active', true)->orderBy('department')->orderBy('name')->get();

        $todayMap = Attendance::whereDate('attendance_date', $date)
            ->get()
            ->keyBy('employee_id');

        $recentAttendances = Attendance::with('employee')
            ->latest('attendance_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total_employees' => $employees->count(),
            'present_today' => $todayMap->whereIn('status', ['Hadir', 'Terlambat'])->count(),
            'late_today' => $todayMap->where('status', 'Terlambat')->count(),
            'leave_today' => $todayMap->whereIn('status', ['Izin', 'Sakit', 'Cuti'])->count(),
        ];

        return view('hr.attendances', compact('date', 'employees', 'todayMap', 'recentAttendances', 'stats'));
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'attendance_date' => 'required|date',
            'check_in' => 'nullable|string|max:10',
            'check_out' => 'nullable|string|max:10',
            'status' => 'required|in:Hadir,Terlambat,Izin,Sakit,Cuti,Alpa',
            'notes' => 'nullable|string|max:180',
        ]);

        Attendance::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'check_in' => $validated['check_in'] ?? '08:00',
                'check_out' => $validated['check_out'] ?? '17:00',
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $emp = Employee::find($validated['employee_id']);
        ActivityLogger::log('HR Ringan', 'Catat Absensi', "Absensi {$emp?->name} ({$validated['attendance_date']}): {$validated['status']}.");

        return back()->with('toast_success', 'Data absensi berhasil disimpan.');
    }
}
