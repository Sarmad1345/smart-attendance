<?php

namespace App\Services;

use App\Models\CheckInLog;
use Illuminate\Pagination\LengthAwarePaginator;

class CheckInLogService
{
    /**
     * @param  array{result: ?string, only_errors: bool}  $filters
     * @return LengthAwarePaginator<int, CheckInLog>
     */
    public function getListings(array $filters): LengthAwarePaginator
    {
        return CheckInLog::with(['user:id,name,employee_code', 'device:id,name'])
            ->when($filters['result'], fn ($q, $result) => $q->where('result', $result))
            ->when($filters['only_errors'], fn ($q) => $q->where('status', '>=', 400))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * Counts for the last 24 hours, so the admin sees at a glance what is happening.
     *
     * @return array{success: int, failed: int, total: int}
     */
    public function getRecentCounts(): array
    {
        $recent = CheckInLog::where('created_at', '>=', now()->subDay())
            ->selectRaw('result, count(*) as total')
            ->groupBy('result')
            ->pluck('total', 'result');

        return [
            'success' => (int) ($recent[CheckInLog::SUCCESS] ?? 0) + (int) ($recent[CheckInLog::ALREADY] ?? 0),
            'failed' => (int) $recent->reject(fn ($v, $k) => in_array($k, [CheckInLog::SUCCESS, CheckInLog::ALREADY], true))->sum(),
            'total' => (int) $recent->sum(),
        ];
    }
}
