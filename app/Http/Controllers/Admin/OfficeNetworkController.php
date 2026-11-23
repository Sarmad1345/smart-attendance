<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeNetwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OfficeNetworkController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/networks/Index', [
            'networks' => OfficeNetwork::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        OfficeNetwork::create($this->validated($request));

        return back()->with('success', 'Office Wi-Fi added.');
    }

    public function update(Request $request, OfficeNetwork $network): RedirectResponse
    {
        $network->update($this->validated($request));

        return back()->with('success', 'Office Wi-Fi updated.');
    }

    public function destroy(OfficeNetwork $network): RedirectResponse
    {
        $network->delete();

        return back()->with('success', 'Office Wi-Fi removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'public_ip' => ['nullable', 'ip'],
            'is_active' => ['boolean'],
        ], [
            'bssid.regex' => 'BSSID must look like a4:00:e2:27:23:04.',
        ]);
    }
}
