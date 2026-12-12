<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class OfficeNetworkCollection extends ResourceCollection
{
    public $collects = OfficeNetworkResource::class;

    // The page reads a plain array: the list is not paginated.
    public static $wrap = null;
}
