<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Support\AuditLogger;
use App\Support\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();

        $locations = AttendanceLocation::query()
            ->withCount([
                'assignments as active_drivers_count' => fn ($q) => $q->activeOn($today),
            ])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q')->trim().'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('attendance.locations.index', compact('locations'));
    }

    public function create(): View
    {
        $defaultRadius = (int) SettingsRepository::get('default_radius_meters', 100);

        return view('attendance.locations.create', compact('defaultRadius'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:20', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $location = AttendanceLocation::create([
            ...$validated,
            'is_active' => true,
        ]);

        AuditLogger::log('attendance', 'location.created', $location, null, $location->toArray());

        return redirect()
            ->route('attendance.locations.index')
            ->with('success', "Lokasi {$location->name} berhasil ditambahkan.");
    }

    public function edit(AttendanceLocation $location): View
    {
        return view('attendance.locations.edit', compact('location'));
    }

    public function update(Request $request, AttendanceLocation $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:20', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $location->only(['name', 'latitude', 'longitude', 'radius_meters']);
        $location->update($validated);

        AuditLogger::log('attendance', 'location.updated', $location, $old, $location->only(['name', 'latitude', 'longitude', 'radius_meters']));

        return redirect()
            ->route('attendance.locations.index')
            ->with('success', "Lokasi {$location->name} berhasil diperbarui.");
    }

    public function toggleStatus(AttendanceLocation $location): RedirectResponse
    {
        $old = ['is_active' => $location->is_active];
        $location->update(['is_active' => ! $location->is_active]);

        AuditLogger::log('attendance', 'location.status_changed', $location, $old, ['is_active' => $location->is_active]);

        $label = $location->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Lokasi {$location->name} berhasil {$label}.");
    }
}
