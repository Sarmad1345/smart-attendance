<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class HolidayCollection extends ResourceCollection
{
    public $collects = HolidayResource::class;

    // The page reads a plain array: the list is not paginated.
    public static $wrap = null;
}
