<?php

namespace Tests\Feature;

use App\Models\LookupSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class LookupSettingImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_categories_are_collapsed_and_each_row_has_its_own_actions(): void
    {
        $this->actingAs(User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]));
        $first = LookupSetting::create([
            'category' => 'office', 'code' => 'FIN', 'label' => 'Finance', 'is_active' => true,
        ]);
        $second = LookupSetting::create([
            'category' => 'office', 'code' => 'HR', 'label' => 'Human Resources', 'is_active' => false,
        ]);

        $response = $this->get(route('admin.settings.index'))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);

        foreach (['office', 'rc', 'pap', 'uacs'] as $category) {
            $this->assertSame(1, $xpath->query("//details[@id='category-{$category}' and not(@open)]")->length);
        }
        $this->assertSame(1, $xpath->query("//input[@id='search-office' and @data-table='table-office']")->length);
        foreach ([$first, $second] as $setting) {
            $id = $setting->id;
            $this->assertSame(1, $xpath->query("//tr[.//form[@id='update-{$id}'] and .//input[@form='update-{$id}' and @name='code'] and .//input[@form='update-{$id}' and @name='label'] and .//button[text()='Save'] and .//button[text()='Delete']]")->length);
        }
        $response->assertSee('Saved: Active')->assertSee('Saved: Inactive');

        $this->put(route('admin.settings.update', $first), [
            'code' => 'FIN', 'label' => 'Finance updated', 'sub_value' => '01', 'incharge' => 'Officer',
            'sort_order' => 2, 'is_active' => 0,
        ])->assertRedirect(route('admin.settings.index'));
        $this->assertDatabaseHas('lookup_settings', ['id' => $first->id, 'label' => 'Finance updated', 'is_active' => false]);
        $this->assertDatabaseHas('lookup_settings', ['id' => $second->id, 'label' => 'Human Resources', 'is_active' => false]);

        $this->delete(route('admin.settings.destroy', $second))->assertRedirect(route('admin.settings.index'));
        $this->assertDatabaseMissing('lookup_settings', ['id' => $second->id]);
        $this->assertDatabaseHas('lookup_settings', ['id' => $first->id]);
    }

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
        ] as $category => $headers) {
            $response = $this->get(route('admin.settings.template', $category))
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');

            $this->assertStringContainsString($headers, $response->streamedContent());
            $settingsPage->assertSee(route('admin.settings.template', $category), false)
                ->assertSee(route('admin.settings.import', $category), false);
        }

        foreach (['pap', 'uacs'] as $category) {
            $response = $this->get(route('admin.settings.template', $category))
                ->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
            $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
            $this->assertSame('Code', $sheet->getCell('A1')->getValue());
            $this->assertSame('Name', $sheet->getCell('B1')->getValue());
            $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('A')->getNumberFormat()->getFormatCode());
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

    public function test_excel_lookup_codes_preserve_text_and_reject_numeric_or_scientific_values(): void
    {
        $this->actingAs(User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]));

        foreach (['pap', 'uacs'] as $category) {
            $content = $this->get(route('admin.settings.template', $category))->streamedContent();
            $file = UploadedFile::fake()->createWithContent('template.xlsx', $content);
            $workbook = (new Xlsx)->load($file->getRealPath());
            $sheet = $workbook->getActiveSheet();
            $sheet->setCellValueExplicit('A2', '00123456789012345678', DataType::TYPE_STRING);
            $sheet->setCellValue('B2', 'Valid code');
            (new XlsxWriter($workbook))->save($file->getRealPath());

            $this->post(route('admin.settings.import', $category), ['file' => $file])
                ->assertRedirect(route('admin.settings.index'))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('lookup_settings', ['category' => $category, 'code' => '00123456789012345678']);

            $sheet->setCellValueExplicit('A3', 123456789, DataType::TYPE_NUMERIC);
            $sheet->setCellValue('B3', 'Numeric code');
            (new XlsxWriter($workbook))->save($file->getRealPath());
            $this->post(route('admin.settings.import', $category), ['file' => $file])
                ->assertSessionHasErrors(['file']);
            $this->assertDatabaseMissing('lookup_settings', ['category' => $category, 'code' => '123456789']);
        }

        $this->post(route('admin.settings.import', 'pap'), [
            'file' => UploadedFile::fake()->createWithContent('pap.csv', "Code,Name\n3.104E+14,Invalid\n"),
        ])->assertSessionHasErrors(['file']);
        $this->post(route('admin.settings.store'), [
            'category' => 'uacs', 'code' => '5.02E+9', 'label' => 'Invalid',
        ])->assertSessionHasErrors(['code']);
    }
}
