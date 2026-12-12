<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Arr;

class CheckInLogCollection extends ResourceCollection
{
    public $collects = CheckInLogResource::class;

    /** Keep the page numbers and links at the top level, where the Vue page reads them. */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return Arr::except($paginated, ['data']);
    }
}
