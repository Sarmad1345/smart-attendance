<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class DeviceCollection extends ResourceCollection
{
    public $collects = DeviceResource::class;

    // The page reads a plain array: the list is not paginated.
    public static $wrap = null;
}
