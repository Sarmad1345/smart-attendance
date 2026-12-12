<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class DeviceService
{
    /** @return Collection<int, Device> */
    public function getListings(): Collection
    {
        return Device::with('user:id,name,employee_code')->latest()->get();
    }

    /**
     * One user's own laptops, for the public docs page; empty when nobody is logged in.
     *
     * @return Collection<int, Device>
     */
    public function getOwnListings(?User $user): Collection
    {
        return $user ? Device::where('user_id', $user->id)->latest()->get() : new Collection;
    }

    /** @return Collection<int, User> */
    public function getEmployeeOptions(): Collection
    {
        return User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']);
    }

    public function createItem(array $data, User $actor): Device
    {
        [$device] = Device::register(User::findOrFail($data['user_id']), $data['name']);

        return $device;
    }

    public function updateItem(Device $device, array $data, User $actor): Device
    {
        $device->update($data);

        return $device;
    }

    public function deleteItem(Device $device, User $actor): void
    {
        $device->delete();
    }

    /** A fresh one-line install command; it replaces any earlier unused one for this device. */
    public function generateInstallCommand(Device $device): string
    {
        $enrollment = DeviceEnrollment::newCodeFor($device);

        return 'irm '.rtrim((string) config('app.url'), '/').'/enroll/'.$enrollment->code.' | iex';
    }
}
