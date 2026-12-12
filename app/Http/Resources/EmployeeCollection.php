<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Arr;

class EmployeeCollection extends ResourceCollection
{
    public $collects = EmployeeResource::class;

    /** Keep the page numbers and links at the top level, where the Vue pages read them. */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return Arr::except($paginated, ['data', 'first_page_url', 'last_page_url', 'prev_page_url', 'next_page_url']);
    }
}
