<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHolidayRequest;
use App\Http\Requests\Admin\UpdateHolidayRequest;
use App\Http\Resources\HolidayCollection;
use App\Models\Holiday;
use App\Services\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HolidayController extends Controller
{
    public function __construct(private readonly HolidayService $holidays) {}

    public function index(): Response
    {
        return Inertia::render('admin/holidays/Index', [
            'holidays' => new HolidayCollection($this->holidays->getListings()),
        ]);
    }

    public function store(StoreHolidayRequest $request): RedirectResponse
    {
        $holiday = $this->holidays->createItem($request->validated(), $request->user());

        return back()->with('success', "Holiday {$holiday->name} added.");
    }

    public function update(UpdateHolidayRequest $request, Holiday $holiday): RedirectResponse
    {
        $holiday = $this->holidays->updateItem($holiday, $request->validated(), $request->user());

        return back()->with('success', "Holiday {$holiday->name} updated.");
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        $this->holidays->deleteItem($holiday, $request->user());

        return back()->with('success', 'Holiday removed.');
    }
}
