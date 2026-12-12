<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\ExchangeEnrollmentRequest;
use App\Services\EnrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class EnrollController extends Controller
{
    public function __construct(private readonly EnrollService $enrollments) {}

    /** Serve the PowerShell bootstrapper for `irm .../enroll/{code} | iex`. */
    public function script(string $code): Response
    {
        return $this->plainText($this->enrollments->getBootstrapScript($code));
    }

    /** Exchange a single-use enrollment code for a freshly rotated device token. */
    public function exchange(ExchangeEnrollmentRequest $request): JsonResponse
    {
        [$body, $status] = $this->enrollments->exchangeCode($request->validated('code'));

        return response()->json($body, $status);
    }

    public function installScript(): Response
    {
        return $this->agentScript('install.ps1');
    }

    public function checkinScript(): Response
    {
        return $this->agentScript('checkin.ps1');
    }

    private function agentScript(string $filename): Response
    {
        $content = $this->enrollments->getAgentScript($filename);
        abort_if($content === null, 404);

        return $this->plainText($content);
    }

    private function plainText(string $content): Response
    {
        return response($content, 200)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
