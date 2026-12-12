<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NetworkType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOfficeNetworkRequest;
use App\Http\Requests\Admin\UpdateOfficeNetworkRequest;
use App\Http\Resources\EmployeeOptionResource;
use App\Http\Resources\OfficeNetworkCollection;
use App\Models\OfficeNetwork;
use App\Services\OfficeNetworkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OfficeNetworkController extends Controller
{
    public function __construct(private readonly OfficeNetworkService $networks) {}

    public function index(): Response
    {
        return Inertia::render('admin/networks/Index', [
            'networks' => new OfficeNetworkCollection($this->networks->getListings()),
            'employees' => EmployeeOptionResource::collection($this->networks->getEmployeeOptions())->resolve(),
            'networkTypes' => NetworkType::options(),
        ]);
    }

    public function store(StoreOfficeNetworkRequest $request): RedirectResponse
    {
        $network = $this->networks->createItem($request->validated(), $request->user());

        return back()->with('success', "{$network->type->label()} Wi-Fi added.");
    }

    public function update(UpdateOfficeNetworkRequest $request, OfficeNetwork $network): RedirectResponse
    {
        $network = $this->networks->updateItem($network, $request->validated(), $request->user());

        return back()->with('success', "{$network->type->label()} Wi-Fi updated.");
    }

    public function destroy(Request $request, OfficeNetwork $network): RedirectResponse
    {
        $this->networks->deleteItem($network, $request->user());

        return back()->with('success', 'Wi-Fi network removed.');
    }
}
