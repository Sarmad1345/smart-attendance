<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDeviceRequest;
use App\Http\Requests\Admin\UpdateDeviceRequest;
use App\Http\Resources\DeviceCollection;
use App\Http\Resources\EmployeeOptionResource;
use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceService $devices) {}

    public function index(): Response
    {
        return Inertia::render('admin/devices/Index', [
            'devices' => new DeviceCollection($this->devices->getListings()),
            'employees' => EmployeeOptionResource::collection($this->devices->getEmployeeOptions())->resolve(),
            'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $device = $this->devices->createItem($request->validated(), $request->user());

        return $this->withInstallCommand($device, "Device {$device->name} registered.");
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        $device = $this->devices->updateItem($device, $request->validated(), $request->user());

        return back()->with('success', $device->is_active ? 'Device activated.' : 'Device deactivated.');
    }

    public function enrollment(Device $device): RedirectResponse
    {
        return $this->withInstallCommand($device, 'Install command ready.');
    }

    public function destroy(Request $request, Device $device): RedirectResponse
    {
        $this->devices->deleteItem($device, $request->user());

        return back()->with('success', 'Device removed.');
    }

    /** Go back with a fresh one-line install command for this device. */
    private function withInstallCommand(Device $device, string $message): RedirectResponse
    {
        return back()
            ->with('success', $message.' The command expires in '.config('attendance.enroll_ttl_minutes').' minutes.')
            ->with('installCommand', $this->devices->generateInstallCommand($device));
    }
}
