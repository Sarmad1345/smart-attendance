<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class HolidayService
{
    /** @return Collection<int, Holiday> */
    public function getListings(): Collection
    {
        return Holiday::orderByDesc('date')->get();
    }

    public function createItem(array $data, User $actor): Holiday
    {
        return Holiday::create($data);
    }

    public function updateItem(Holiday $holiday, array $data, User $actor): Holiday
    {
        $holiday->update($data);

        return $holiday;
    }

    public function deleteItem(Holiday $holiday, User $actor): void
    {
        $holiday->delete();
    }
}
