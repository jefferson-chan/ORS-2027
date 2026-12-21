<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(private SpreadsheetService $spreadsheets) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredRecords($request->user(), $filters);
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();
        $completeness = (clone $query)->selectRaw("
            COALESCE(SUM(CASE WHEN EXISTS (
                SELECT 1 FROM production.ors_records AS tracking
                WHERE tracking.id_no = ors_records.id_no AND tracking.encoded_at IS NOT NULL AND CAST(tracking.encoded_at AS CHAR) <> ''
            ) THEN 1 ELSE 0 END), 0) AS received_count,
            COALESCE(SUM(CASE WHEN EXISTS (
                SELECT 1 FROM production.ors_records AS tracking
                WHERE tracking.id_no = ors_records.id_no AND tracking.released_at IS NOT NULL AND CAST(tracking.released_at AS CHAR) <> ''
            ) THEN 1 ELSE 0 END), 0) AS released_count,
            COALESCE(SUM(CASE WHEN EXISTS (
                SELECT 1 FROM production.ors_records AS tracking
                WHERE tracking.id_no = ors_records.id_no AND tracking.encoded_at IS NOT NULL AND CAST(tracking.encoded_at AS CHAR) <> ''
                    AND tracking.released_at IS NOT NULL AND CAST(tracking.released_at AS CHAR) <> ''
            ) THEN 1 ELSE 0 END), 0) AS complete_count
        ")->first();
        $records = $query->orderByDesc('date_created')->orderByDesc('id')->paginate(25)->withQueryString();
        $recordNumbers = $records->getCollection()->pluck('id_no')->filter(fn ($id) => $id !== null && $id !== '')->unique();
        $trackingRecords = $recordNumbers->isEmpty()
            ? collect()
            : DB::table('production.ors_records')
                ->whereIn('id_no', $recordNumbers)
                ->get(['id_no', 'status', 'encoded_at', 'released_at', 'norsa_received_at', 'norsa_released_at', 'received_by']);

        if ($trackingRecords->pluck('id_no')->duplicates()->isNotEmpty()) {
            throw new \RuntimeException('Production ORS records contain duplicate id_no values.');
        }

        return view('dashboard', [
            'records' => $records,
            'trackingRecords' => $trackingRecords->keyBy('id_no'),
            'summary' => $summary,
            'completeness' => $completeness,
            'filters' => $filters,
            'offices' => $this->filterOptions($request->user(), 'office'),
            'paps' => $this->filterOptions($request->user(), 'pap'),
            'documentTypes' => $this->filterOptions($request->user(), 'transaction_type'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredRecords($request->user(), $filters);
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();
        $records = $query->orderBy('date_created')->orderBy('id')->get();
        $headers = [
            'ORS No.', 'Payee', 'Office', 'RC Code', 'Document Type', 'Particulars',
            'PAP', 'Object Code', 'Amount', 'Activity Code', 'Serial No.', 'Fund Cluster', 'Date Created',
        ];
        $columns = [
            'id_no', 'payee', 'office', 'rc_code', 'transaction_type', 'particulars',
            'pap', 'object_code', 'amount', 'activity_code', 'serial_no', 'fund_cluster', 'date_created',
        ];

        $rows = [
            ['Transactional Documents Summary'],
            ['Transactions', (int) $summary->transaction_count],
            ['Total Amount', (float) $summary->total_amount],
            ['Office Filter', $filters['office'] ?? 'All Offices'],
            ['PAP Filter', $filters['pap'] ?? 'All PAPs'],
            ['Document Type Filter', $filters['document_type'] ?? 'All Document Types'],
            [],
            $headers,
        ];
        foreach ($records as $record) {
            $row = [];
            foreach ($columns as $column) {
                $value = $record->{$column};
                $row[] = $value instanceof \DateTimeInterface
                    ? $value->format('Y-m-d H:i:s')
                    : ($column === 'amount' ? (float) $value : $value);
            }
            $rows[] = $row;
        }

        return $this->spreadsheets->download($rows, 'Transactional_Documents_'.now()->format('Ymd_His').'.xlsx', ['G', 'H', 'L']);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'office' => ['nullable', 'string', 'max:255'],
            'pap' => ['nullable', 'string', 'max:255'],
            'document_type' => ['nullable', 'string', 'max:150'],
        ]);
    }

    private function visibleRecords(User $user): Builder
    {
        return OrsRecord::query()
            ->when(! $user->is_admin, fn (Builder $query) => $query->where('email', $user->email));
    }

    private function filteredRecords(User $user, array $filters): Builder
    {
        return $this->visibleRecords($user)
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('id_no', 'like', "%{$search}%")
                        ->orWhere('payee', 'like', "%{$search}%")
                        ->orWhere('office', 'like', "%{$search}%")
                        ->orWhere('rc_code', 'like', "%{$search}%");
                });
            })
            ->when(filled($filters['office'] ?? null), fn (Builder $query) => $query->where('office', $filters['office']))
            ->when(filled($filters['pap'] ?? null), fn (Builder $query) => $query->where('pap', $filters['pap']))
            ->when(filled($filters['document_type'] ?? null), fn (Builder $query) => $query->where('transaction_type', $filters['document_type']));
    }

    private function filterOptions(User $user, string $column): Collection
    {
        return $this->visibleRecords($user)
            ->whereNotNull($column)
            ->where($column, '<>', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }
}
