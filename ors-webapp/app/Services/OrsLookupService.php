<?php

namespace App\Services;

use App\Models\LookupSetting;
use App\Models\OrsChecklist;

class OrsLookupService
{
    /**
     * @return array{rc: array<string, array{office: string, subValue: string, incharge: string}>, offices: array<int, string>, pap: array<int, array{code: string, label: string}>, uacs: array<int, array{code: string, label: string}>, checklist: array<int, array{name: string, docs: array<int, string>}>}
     */
    public function data(): array
    {
        $data = [
            'rc' => [],
            'checklist' => OrsChecklist::lookupOptions(),
            'offices' => [],
            'pap' => [],
            'uacs' => [],
        ];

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

        return $data;
    }

    /**
     * @return array<int, string>
     */
    public function requirementsFor(?string $transactionType): array
    {
        return OrsChecklist::requirementsFor($transactionType);
    }
}
