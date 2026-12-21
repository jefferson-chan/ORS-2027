<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const EXPORT_HEADERS = [
        'ORS No.', 'Payee', 'Office', 'RC Code', 'Document Type', 'Particulars',
        'PAP', 'Object Code', 'Amount', 'Activity Code', 'Serial No.', 'Fund Cluster', 'Date Created',
    ];

    private const EXPORT_COLUMNS = [
        'id_no', 'payee', 'office', 'rc_code', 'transaction_type', 'particulars',
        'pap', 'object_code', 'amount', 'activity_code', 'serial_no', 'fund_cluster', 'date_created',
    ];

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
            'offices' => $this->filterOptions($this->visibleRecords($request->user()), 'office'),
            'paps' => $this->filterOptions($this->visibleRecords($request->user()), 'pap'),
            'documentTypes' => $this->filterOptions($this->visibleRecords($request->user()), 'transaction_type'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return $this->exportExcel($this->filteredRecords($request->user(), $filters), $filters);
    }

    public function report(Request $request): View
    {
        $filters = $this->validatedReportFilters($request);
        $hasFilters = $this->hasReportFilters($filters);
        $summary = null;
        $breakdown = collect();
        if ($hasFilters) {
            $query = $this->applyFilters(OrsRecord::query(), $filters);
            $summary = (clone $query)
                ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
                ->first();
            $breakdown = (clone $query)
                ->selectRaw('transaction_type, COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
                ->groupBy('transaction_type')
                ->orderByDesc('transaction_count')
                ->orderBy('transaction_type')
                ->get();
        }

        return view('reports.index', [
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'summary' => $summary,
            'breakdown' => $breakdown,
            'offices' => $this->filterOptions(OrsRecord::query(), 'office'),
            'paps' => $this->filterOptions(OrsRecord::query(), 'pap'),
            'documentTypes' => $this->filterOptions(OrsRecord::query(), 'transaction_type'),
        ]);
    }

    public function reportExport(Request $request, string $format): StreamedResponse
    {
        $filters = $this->validatedReportFilters($request);
        if (! $this->hasReportFilters($filters)) {
            throw ValidationException::withMessages(['filters' => 'Select at least one report filter before exporting.']);
        }

        $query = $this->applyFilters(OrsRecord::query(), $filters);
        if ($format === 'xlsx') {
            return $this->exportExcel($query, $filters);
        }

        $query->orderBy('date_created')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to write the report CSV.');
            }

            try {
                if (fputcsv($handle, self::EXPORT_HEADERS, ',', '"', '') === false) {
                    throw new \RuntimeException('Unable to write the report CSV.');
                }
                foreach ($query->cursor() as $record) {
                    $row = [];
                    foreach (self::EXPORT_COLUMNS as $column) {
                        $value = $record->{$column};
                        $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string) $value;
                        if ($column !== 'amount' && preg_match('/^(?:[\x00-\x20]*[=+\-@]|[\t\r\n])/', $value)) {
                            $value = "'".$value;
                        }
                        $row[] = $value;
                    }
                    if (fputcsv($handle, $row, ',', '"', '') === false) {
                        throw new \RuntimeException('Unable to write the report CSV.');
                    }
                }
            } finally {
                fclose($handle);
            }
        }, 'Transactional_Documents_'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function exportExcel(Builder $query, array $filters): StreamedResponse
    {
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();
        $records = $query->orderBy('date_created')->orderBy('id')->get();

        $rows = [
            ['Transactional Documents Summary'],
            ['Transactions', (int) $summary->transaction_count],
            ['Total Amount', (float) $summary->total_amount],
            ['Office Filter', $filters['office'] ?? 'All Offices'],
            ['PAP Filter', $filters['pap'] ?? 'All PAPs'],
            ['Document Type Filter', $filters['document_type'] ?? 'All Document Types'],
        ];
        if (filled($filters['start_date'] ?? null) || filled($filters['end_date'] ?? null)) {
            $rows[] = ['Start Date', $filters['start_date'] ?? 'Any date'];
            $rows[] = ['End Date', $filters['end_date'] ?? 'Any date'];
        }
        $rows[] = [];
        $rows[] = self::EXPORT_HEADERS;
        foreach ($records as $record) {
            $row = [];
            foreach (self::EXPORT_COLUMNS as $column) {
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

    private function validatedReportFilters(Request $request): array
    {
        $endDateRules = ['nullable', 'date_format:Y-m-d'];
        if (filled($request->input('start_date'))) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return $request->validate([
            'office' => ['nullable', 'string', 'max:255'],
            'pap' => ['nullable', 'string', 'max:255'],
            'document_type' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => $endDateRules,
        ]);
    }

    private function hasReportFilters(array $filters): bool
    {
        return collect($filters)->contains(fn ($value) => filled($value));
    }

    private function visibleRecords(User $user): Builder
    {
        return OrsRecord::query()
            ->when(! $user->is_admin, fn (Builder $query) => $query->where('email', $user->email));
    }

    private function filteredRecords(User $user, array $filters): Builder
    {
        return $this->applyFilters($this->visibleRecords($user), $filters);
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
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
            ->when(filled($filters['document_type'] ?? null), fn (Builder $query) => $query->where('transaction_type', $filters['document_type']))
            ->when(filled($filters['start_date'] ?? null), fn (Builder $query) => $query->whereDate('date_created', '>=', $filters['start_date']))
            ->when(filled($filters['end_date'] ?? null), fn (Builder $query) => $query->whereDate('date_created', '<=', $filters['end_date']));
    }

    private function filterOptions(Builder $query, string $column): Collection
    {
        return $query
            ->whereNotNull($column)
            ->where($column, '<>', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }
}
