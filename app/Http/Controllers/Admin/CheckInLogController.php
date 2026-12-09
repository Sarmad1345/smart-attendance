<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckInLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CheckInLogController extends Controller
{
    public function index(Request $request): Response
    {
        $tz = config('attendance.timezone');

        $data = $request->validate([
            'result' => ['nullable', Rule::in([
                CheckInLog::SUCCESS, CheckInLog::ALREADY, CheckInLog::INVALID_TOKEN,
                CheckInLog::NOT_OFFICE_NETWORK, CheckInLog::HOME_NETWORK,
                CheckInLog::WRONG_IP, CheckInLog::VALIDATION_ERROR,
            ])],
            'only_errors' => ['nullable', 'boolean'],
        ]);

        $result = $data['result'] ?? null;
        $onlyErrors = (bool) ($data['only_errors'] ?? false);

        $logs = CheckInLog::with(['user:id,name,employee_code', 'device:id,name'])
            ->when($result, fn ($q) => $q->where('result', $result))
            ->when($onlyErrors, fn ($q) => $q->where('status', '>=', 400))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (CheckInLog $log) => [
                'id' => $log->id,
                'time' => $log->created_at?->timezone($tz)->format('d M Y, h:i:s A'),
                'employee' => $log->user?->name,
                'employee_code' => $log->user?->employee_code,
                'device' => $log->device?->name,
                'ssid' => $log->ssid,
                'bssid' => $log->bssid,
                'ip_address' => $log->ip_address,
                'status' => $log->status,
                'result' => $log->result,
                'message' => $log->message,
            ]);

        // Counts for the last 24 hours, so the admin sees at a glance what is happening.
        $since = now()->subDay();
        $recent = CheckInLog::where('created_at', '>=', $since)
            ->selectRaw('result, count(*) as total')
            ->groupBy('result')
            ->pluck('total', 'result');

        return Inertia::render('admin/logs/Index', [
            'filters' => ['result' => $result, 'only_errors' => $onlyErrors],
            'logs' => $logs,
            'last24h' => [
                'success' => (int) ($recent[CheckInLog::SUCCESS] ?? 0) + (int) ($recent[CheckInLog::ALREADY] ?? 0),
                'failed' => (int) $recent->reject(fn ($v, $k) => in_array($k, [CheckInLog::SUCCESS, CheckInLog::ALREADY], true))->sum(),
                'total' => (int) $recent->sum(),
            ],
        ]);
    }
}
