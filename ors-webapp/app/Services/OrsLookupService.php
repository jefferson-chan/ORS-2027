<?php

namespace App\Services;

use App\Models\LookupSetting;
use App\Models\OrsChecklist;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class OrsLookupService
{
    /**
     * @return array{available: bool, message: ?string, rc: array<string, array{office: string, subValue: string, incharge: string}>, offices: array<int, string>, pap: array<int, array{code: string, label: string}>, uacs: array<int, array{code: string, label: string}>, checklist: array<int, array{name: string, docs: array<int, string>}>}
     */
    public function data(): array
    {
        $endpoint = trim((string) config('services.ors_lookup.endpoint'));
        if ($endpoint === '') {
            $unavailable = $this->unavailable('Google Sheets lookups are not configured. Contact the administrator.');
            $this->mergeAdminSettings($unavailable);

            return $unavailable;
        }

        try {
            $data = Cache::remember(
                'ors-sheet-lookups-'.hash('sha256', $endpoint),
                now()->addMinutes(30),
                fn (): array => $this->fetch($endpoint),
            );
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            Log::warning('Unable to load ORS lookup data from Google Sheets.', [
                'exception' => $exception::class,
            ]);

            $unavailable = $this->unavailable('Google Sheets lookups are temporarily unavailable. Please try again later.');
            $this->mergeAdminSettings($unavailable);

            return $unavailable;
        }

        $this->importMissingChecklists($data['checklist']);
        $result = [
            'available' => true,
            'message' => null,
            'rc' => $data['rc'],
            'checklist' => OrsChecklist::lookupOptions(),
            'offices' => [],
            'pap' => [],
            'uacs' => [],
        ];
        $this->mergeAdminSettings($result);

        return $result;
    }

    /**
     * @return array<int, string>
     */
    public function requirementsFor(?string $transactionType): array
    {
        return OrsChecklist::requirementsFor($transactionType);
    }

    /**
     * @return array{rc: array<string, array{office: string, subValue: string, incharge: string}>, checklist: array<int, array{name: string, docs: array<int, string>}>}
     */
    private function fetch(string $endpoint): array
    {
        $query = ['action' => 'lookups'];
        $token = trim((string) config('services.ors_lookup.token'));
        if ($token !== '') {
            $query['token'] = $token;
        }

        $payload = Http::acceptJson()
            ->timeout(10)
            ->get($endpoint, $query)
            ->throw()
            ->json();

        if (! is_array($payload)
            || ! is_array($payload['rc'] ?? null)
            || ! is_array($payload['checklist'] ?? null)) {
            throw new UnexpectedValueException('The Google Sheets lookup response has an invalid shape.');
        }

        $rc = [];
        foreach ($payload['rc'] as $code => $entry) {
            if ((! is_string($code) && ! is_int($code)) || ! is_array($entry)) {
                continue;
            }

            $code = trim((string) $code);
            if ($code === '') {
                continue;
            }

            $rc[$code] = [
                'office' => is_scalar($entry['office'] ?? null) ? trim((string) $entry['office']) : '',
                'subValue' => is_scalar($entry['subValue'] ?? null) ? trim((string) $entry['subValue']) : '',
                'incharge' => is_scalar($entry['incharge'] ?? null) ? trim((string) $entry['incharge']) : '',
            ];
        }

        $checklist = [];
        foreach ($payload['checklist'] as $transaction) {
            if (! is_array($transaction) || ! is_string($transaction['name'] ?? null)) {
                continue;
            }

            $name = trim($transaction['name']);
            if ($name === '') {
                continue;
            }

            $docs = is_array($transaction['docs'] ?? null)
                ? array_values(array_filter(array_map(
                    static fn ($doc): string => is_scalar($doc) ? trim((string) $doc) : '',
                    $transaction['docs'],
                ), static fn (string $doc): bool => $doc !== ''))
                : [];

            $checklist[] = ['name' => $name, 'docs' => $docs];
        }

        return ['rc' => $rc, 'checklist' => $checklist];
    }

    /**
     * @param  array<int, array{name: string, docs: array<int, string>}>  $checklists
     */
    private function importMissingChecklists(array $checklists): void
    {
        $existing = OrsChecklist::query()
            ->pluck('transaction_type')
            ->mapWithKeys(static fn (string $name): array => [mb_strtolower($name) => true])
            ->all();
        $now = now();
        $rows = [];

        foreach ($checklists as $checklist) {
            $key = mb_strtolower($checklist['name']);
            if (isset($existing[$key])) {
                continue;
            }

            $existing[$key] = true;
            $rows[] = [
                'transaction_type' => $checklist['name'],
                'requirements' => json_encode($checklist['docs'], JSON_THROW_ON_ERROR),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            OrsChecklist::query()->insertOrIgnore($rows);
        }
    }

    /**
     * @return array{available: false, message: string, rc: array<string, array{office: string, subValue: string, incharge: string}>, offices: array<int, string>, pap: array<int, array{code: string, label: string}>, uacs: array<int, array{code: string, label: string}>, checklist: array<int, array{name: string, docs: array<int, string>}>}
     */
    private function unavailable(string $message): array
    {
        return [
            'available' => false,
            'message' => $message,
            'rc' => [],
            'checklist' => OrsChecklist::lookupOptions(),
            'offices' => [],
            'pap' => [],
            'uacs' => [],
        ];
    }

    /**
     * Merge administrator-managed settings into remote sheet lookups.
     *
     * @param  array<string, mixed>  $data
     */
    private function mergeAdminSettings(array &$data): void
    {
        $settings = LookupSetting::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        foreach ($settings as $setting) {
            $code = trim($setting->code ?? '');
            $label = trim($setting->label);

            if (in_array($setting->category, ['office', 'rc'], true) && $code !== '') {
                $data['rc'][$code] = [
                    'office' => $label,
                    'subValue' => trim($setting->sub_value ?? ''),
                    'incharge' => trim($setting->incharge ?? ''),
                ];
                $data['offices'][] = $label;
            } elseif ($setting->category === 'office' && $label !== '') {
                $data['offices'][] = $label;
            } elseif ($setting->category === 'pap' && $code !== '') {
                $data['pap'][] = ['code' => $code, 'label' => $label];
            } elseif ($setting->category === 'uacs' && $code !== '') {
                $data['uacs'][] = ['code' => $code, 'label' => $label];
            }
        }

        $data['offices'] = array_values(array_unique($data['offices']));
        ksort($data['rc']);
    }
}
