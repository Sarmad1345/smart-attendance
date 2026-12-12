<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\ResourceCollection;

class AgentNetworkCollection extends ResourceCollection
{
    public $collects = AgentNetworkResource::class;
}
