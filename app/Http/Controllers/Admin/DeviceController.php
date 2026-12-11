<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceEnrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function index(): Response
    {
        $tz = config('attendance.timezone');

        return Inertia::render('admin/devices/Index', [
            'devices' => Device::with('user:id,name,employee_code')
                ->latest()
                ->get()
                ->map(fn (Device $d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'is_active' => $d->is_active,
                    'employee' => $d->user->name,
                    'employee_code' => $d->user->employee_code,
                    'last_seen' => $d->last_seen_at?->timezone($tz)->format('d M Y, h:i A'),
                    'error' => $d->agent_error,
                    'error_at' => $d->agent_error_at?->timezone($tz)->format('d M, h:i A'),
                ]),
            'employees' => User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']),
            'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Employee->value)],
            'name' => ['required', 'string', 'max:255'],
        ]);

        [$device] = Device::register(User::findOrFail($data['user_id']), $data['name']);

        return $this->withInstallCommand($device, "Device {$device->name} registered.");
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $device->update($data);

        return back()->with('success', $device->is_active ? 'Device activated.' : 'Device deactivated.');
    }

    public function enrollment(Device $device): RedirectResponse
    {
        return $this->withInstallCommand($device, 'Install command ready.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        $device->delete();

        return back()->with('success', 'Device removed.');
    }

    /** Go back with a fresh one-line install command for this device. */
    private function withInstallCommand(Device $device, string $message): RedirectResponse
    {
        $enrollment = DeviceEnrollment::newCodeFor($device);
        $command = 'irm '.rtrim((string) config('app.url'), '/').'/enroll/'.$enrollment->code.' | iex';

        return back()
            ->with('success', $message.' The command expires in '.config('attendance.enroll_ttl_minutes').' minutes.')
            ->with('installCommand', $command);
    }
}
