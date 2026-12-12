<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class AttendanceCollection extends ResourceCollection
{
    public $collects = AttendanceResource::class;

    // The page reads a plain array: the month is not paginated.
    public static $wrap = null;
}
