<?php

namespace Tests\Feature;

use App\Models\LookupSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LookupSettingImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_can_download_templates_for_each_lookup_category(): void
    {
        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);

        $settingsPage = $this->get(route('admin.settings.index'))->assertOk();
        foreach ([
            'office' => 'RCAcr,RCDescription,RCCode2,Incharge',
            'rc' => 'RCAcr,RCDescription,RCCode2,Incharge',
            'pap' => 'Code,Name',
            'uacs' => 'Code,Name',
        ] as $category => $headers) {
            $response = $this->get(route('admin.settings.template', $category))
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');

            $this->assertStringContainsString($headers, $response->streamedContent());
            $settingsPage->assertSee(route('admin.settings.template', $category), false)
                ->assertSee(route('admin.settings.import', $category), false);
        }
    }

    public function test_admin_bulk_import_updates_matching_codes_and_adds_rows_for_each_category(): void
    {
        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        LookupSetting::create([
            'category' => 'office',
            'code' => 'FIN',
            'label' => 'Old Finance Name',
        ]);
        $this->actingAs($admin);

        $imports = [
            'office' => [
                "RCAcr,RCDescription,RCCode2,Incharge\nFIN,Finance Division,01-02,Jane Doe\nNEW,New Office,03-04,John Doe\n",
                ['category' => 'office', 'code' => 'FIN', 'label' => 'Finance Division', 'sub_value' => '01-02', 'incharge' => 'Jane Doe'],
            ],
            'rc' => [
                "RCAcr,RCDescription,RCCode2,Incharge\nLEGACY,Legacy Office,05-06,Pat Smith\n",
                ['category' => 'rc', 'code' => 'LEGACY', 'label' => 'Legacy Office', 'sub_value' => '05-06', 'incharge' => 'Pat Smith'],
            ],
            'pap' => [
                "Code,Name\n310200100004000,Textbooks and other Instructional Materials\n",
                ['category' => 'pap', 'code' => '310200100004000', 'label' => 'Textbooks and other Instructional Materials'],
            ],
            'uacs' => [
                "Code,Name\n5021499000,Other Maintenance and Operating Expenses\n",
                ['category' => 'uacs', 'code' => '5021499000', 'label' => 'Other Maintenance and Operating Expenses'],
            ],
        ];

        foreach ($imports as $category => [$contents, $expected]) {
            $this->post(route('admin.settings.import', $category), [
                'file' => UploadedFile::fake()->createWithContent($category.'.csv', $contents),
            ])->assertRedirect(route('admin.settings.index'));

            $this->assertDatabaseHas('lookup_settings', $expected);
        }

        $this->assertDatabaseHas('lookup_settings', ['category' => 'office', 'code' => 'NEW']);
        $this->assertDatabaseCount('lookup_settings', 5);
    }

    public function test_invalid_bulk_import_does_not_partially_update_lookup_settings(): void
    {
        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        LookupSetting::create([
            'category' => 'pap',
            'code' => 'EXISTING',
            'label' => 'Original Name',
        ]);
        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.import', 'pap'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'pap.csv',
                    "Code,Name\nEXISTING,Changed Name\nMISSING,\n",
                ),
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseHas('lookup_settings', [
            'category' => 'pap',
            'code' => 'EXISTING',
            'label' => 'Original Name',
        ]);
        $this->assertDatabaseCount('lookup_settings', 1);
    }
}
