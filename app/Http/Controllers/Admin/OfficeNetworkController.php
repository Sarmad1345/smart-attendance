<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NetworkType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OfficeNetworkController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/networks/Index', [
            'networks' => OfficeNetwork::with('user:id,name,employee_code')
                ->orderBy('type')
                ->orderBy('name')
                ->get()
                ->map(fn (OfficeNetwork $network) => [
                    'id' => $network->id,
                    'name' => $network->name,
                    'type' => $network->type->value,
                    'type_label' => $network->type->label(),
                    'user_id' => $network->user_id,
                    'employee' => $network->user?->name,
                    'employee_code' => $network->user?->employee_code,
                    'ssid' => $network->ssid,
                    'bssid' => $network->bssid,
                    'public_ip' => $network->public_ip,
                    'is_active' => $network->is_active,
                ]),
            'employees' => User::where('role', Role::Employee)
                ->orderBy('name')
                ->get(['id', 'name', 'employee_code']),
            'networkTypes' => NetworkType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $network = OfficeNetwork::create($this->validated($request));

        return back()->with('success', "{$network->type->label()} Wi-Fi added.");
    }

    public function update(Request $request, OfficeNetwork $network): RedirectResponse
    {
        $network->update($this->validated($request));

        return back()->with('success', "{$network->type->label()} Wi-Fi updated.");
    }

    public function destroy(OfficeNetwork $network): RedirectResponse
    {
        $network->delete();

        return back()->with('success', 'Wi-Fi network removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(NetworkType::class)],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Employee->value)],
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'public_ip' => ['nullable', 'ip'],
            'is_active' => ['boolean'],
        ], [
            'bssid.regex' => 'BSSID must look like a4:00:e2:27:23:04.',
        ]);

        if ($data['type'] !== NetworkType::Home->value) {
            $data['user_id'] = null;
        } else {
            $data['public_ip'] = null;
        }

        return $data;
    }
}
