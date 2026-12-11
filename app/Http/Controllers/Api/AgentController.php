<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AgentErrorRequest;
use App\Services\AgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function __construct(private readonly AgentService $agent) {}

    public function networks(Request $request): JsonResponse
    {
        return response()->json($this->agent->getNetworks($request->attributes->get('device')));
    }

    public function error(AgentErrorRequest $request): JsonResponse
    {
        $this->agent->reportError($request->validated(), $request->attributes->get('device'), $request->ip());

        return response()->json(['received' => true]);
    }
}
