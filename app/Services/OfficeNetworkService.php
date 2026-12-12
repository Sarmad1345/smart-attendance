<?php

namespace App\Services;

use App\Enums\NetworkType;
use App\Enums\Role;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class OfficeNetworkService
{
    /** @return Collection<int, OfficeNetwork> */
    public function getListings(): Collection
    {
        return OfficeNetwork::with('user:id,name,employee_code')
            ->orderBy('type')
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, User> */
    public function getEmployeeOptions(): Collection
    {
        return User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']);
    }

    public function createItem(array $data, User $actor): OfficeNetwork
    {
        return OfficeNetwork::create($this->forType($data));
    }

    public function updateItem(OfficeNetwork $network, array $data, User $actor): OfficeNetwork
    {
        $network->update($this->forType($data));

        return $network;
    }

    public function deleteItem(OfficeNetwork $network, User $actor): void
    {
        $network->delete();
    }

    /** Employee applies only to Home; public IP only to office types. */
    private function forType(array $data): array
    {
        if ($data['type'] !== NetworkType::Home->value) {
            $data['user_id'] = null;
        } else {
            $data['public_ip'] = null;
        }

        return $data;
    }
}
