<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class LeaveCollection extends ResourceCollection
{
    public $collects = LeaveResource::class;

    // The page reads a plain array: the list is not paginated.
    public static $wrap = null;
}
