<?php

namespace Tests\Feature;

use App\Models\LookupSetting;
use App\Models\OrsChecklist;
use App\Models\OrsRecord;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class OrsRecordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['approval_status' => 'approved']));
    }

    public function test_guest_is_redirected_to_sign_in_for_records(): void
    {
        Auth::logout();

        $this->get(route('ors.index'))
            ->assertRedirect(route('login'));
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->get(route('dashboard.export'))
            ->assertRedirect(route('login'));
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
        $this->get(route('reports.export', ['format' => 'csv']))
            ->assertRedirect(route('login'));
    }

    public function test_guest_sees_portal_and_account_request_pages(): void
    {
        Auth::logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ORS Template 2027')
            ->assertSee('approved by an administrator')
            ->assertSee('Request an account');

        $this->get('/login')->assertOk()->assertSee('ORS Records sign in');
        $this->get('/register')->assertOk()->assertSee('Request an ORS account');
    }

    public function test_public_portal_home_links_to_ors_records(): void
    {
        $home = $this->get(route('home'))
            ->assertOk()
            ->assertSee('ORS Template 2027')
            ->assertSee('Box B Signatory Reference')
            ->assertSee('Open ORS Records')
            ->assertSee(route('ors.index'))
            ->assertSee('GASS-OFFICE')
            ->assertSee(route('ors.gass'))
            ->assertSee('Dashboard')
            ->assertSee(route('dashboard'))
            ->assertSee('Reports')
            ->assertSee(route('reports.index'))
            ->assertDontSee('Click here for GMS fund')
            ->assertDontSee('Click here for Support to Operations')
            ->assertDontSee('Click here for School Subsidies')
            ->assertDontSee('Export ORS Report');

        $this->assertSame(4, substr_count($home->getContent(), 'class="nav-btn"'));
    }

    public function test_approved_user_can_view_the_entry_form_and_all_columns(): void
    {
        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('Create ORS record')
            ->assertSee('Appendix 11')
            ->assertSee('DepEd Logo')
            ->assertSee('STATUS OF OBLIGATION')
            ->assertSee('Allotment Class')
            ->assertSee('Fund Cluster')
            ->assertDontSee('GASS Upload')
            ->assertDontSee('Open GASS Upload')
            ->assertDontSee(route('ors.gass'))
            ->assertDontSee('Encoder Email (optional)')
            ->assertSee('min-height: 0; margin: 0; padding: 0; overflow: hidden;', false);
    }

    public function test_ors_entry_is_initially_disabled_until_the_classifications_are_selected(): void
    {
        $response = $this->get(route('ors.index'))->assertOk();
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);

        $this->assertSame(1, $xpath->query('//fieldset[@id="orsFields" and @disabled]')->length);
        $this->assertSame(1, $xpath->query('//button[@id="submitOrs" and @disabled]')->length);
        foreach (['serial_no', 'fund_cluster', 'payee', 'office', 'rc_code', 'particulars', 'activity_code', 'pap', 'object_code', 'amount', 'head_incharge', 'head_position', 'budget_chief', 'designation'] as $id) {
            $this->assertSame(1, $xpath->query("//fieldset[@id='orsFields']//*[@id='$id']")->length);
        }
        foreach (['transaction_type', 'allotment_class', 'expense_class'] as $id) {
            $this->assertSame(1, $xpath->query("//select[@id='$id' and not(ancestor::fieldset[@id='orsFields'])]")->length);
        }
    }

    public function test_records_pagination_preserves_search_and_navigates_between_pages(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            OrsRecord::create([
                'id_no' => sprintf('ORS-%05d', $i),
                'payee' => 'Pagination Test',
                'office' => 'Sample Office',
                'rc_code' => 'FS-AD',
                'particulars' => 'Sample particulars',
                'pap' => 'PAP-01',
                'amount' => '100.00',
                'activity_code' => 'ACT-01',
                'head_incharge' => 'Head Name',
                'date_created' => now(),
                'head_position' => 'Director',
                'budget_chief' => 'Budget Chief',
                'designation' => 'Chief',
                'email' => auth()->user()->email,
            ]);
        }

        $this->get(route('ors.index', ['search' => 'Pagination Test']))
            ->assertOk()
            ->assertSee('ORS-00016')
            ->assertDontSee('ORS-00001')
            ->assertSee('search=Pagination%20Test&amp;page=2', false)
            ->assertSee('rel="next"', false);

        $this->get(route('ors.index', ['search' => 'Pagination Test', 'page' => 2]))
            ->assertOk()
            ->assertSee('ORS-00001')
            ->assertDontSee('ORS-00016')
            ->assertSee('search=Pagination%20Test&amp;page=1', false)
            ->assertSee('rel="prev"', false);
    }

    public function test_regular_users_see_their_records_while_admins_see_all_records(): void
    {
        $attributes = [
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample particulars',
            'pap' => '310400100001000',
            'object_code' => '5020101000',
            'amount' => '100.00',
            'activity_code' => 'ACT-2026-01',
            'head_incharge' => 'Head Name',
            'date_created' => now(),
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'SERIAL-001',
            'fund_cluster' => '01101101',
            'transaction_type' => 'Payment',
            'submission_id' => (string) Str::uuid(),
        ];

        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-OWN001',
            'payee' => 'Logged In User Record',
            'email' => auth()->user()->email,
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-OTHER1',
            'payee' => 'Other User Record',
            'email' => 'other-user@example.org',
            'submission_id' => (string) Str::uuid(),
        ]);

        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('Logged In User Record')
            ->assertDontSee('Other User Record');

        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        $this->actingAs($admin)
            ->get(route('ors.index'))
            ->assertOk()
            ->assertSee('All ORS records')
            ->assertSee('Logged In User Record')
            ->assertSee('Other User Record')
            ->assertSee('other-user@example.org')
            ->assertSee(route('dashboard'));
    }

    public function test_dashboard_filters_all_office_transactions_and_exports_the_filtered_summary(): void
    {
        $this->createProductionTrackingTable();
        $this->actingAs(User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]));

        $attributes = [
            'rc_code' => 'RC-01',
            'particulars' => 'Office transaction details',
            'object_code' => '5020101000',
            'activity_code' => 'ACT-2026-01',
            'head_incharge' => 'Head Name',
            'date_created' => now(),
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'SERIAL-001',
            'fund_cluster' => '01101101',
            'email' => 'another-encoder@example.org',
        ];
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-DASH01',
            'payee' => 'Matching Office Transaction',
            'office' => 'Finance Office',
            'pap' => '0310400100001000',
            'amount' => '125.50',
            'transaction_type' => 'Purchase Order',
            'submission_id' => (string) Str::uuid(),
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-DASH02',
            'payee' => 'Different Document Type',
            'office' => 'Finance Office',
            'pap' => '0310400100001000',
            'amount' => '50.00',
            'transaction_type' => 'Payment Voucher',
            'submission_id' => (string) Str::uuid(),
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-DASH03',
            'payee' => 'Different Office',
            'office' => 'Operations Office',
            'pap' => '0310400100001000',
            'amount' => '75.00',
            'transaction_type' => 'Purchase Order',
            'submission_id' => (string) Str::uuid(),
        ]);

        $filters = [
            'office' => 'Finance Office',
            'pap' => '0310400100001000',
            'document_type' => 'Purchase Order',
        ];
        $this->get(route('dashboard', $filters))
            ->assertOk()
            ->assertSee('Matching Office Transaction')
            ->assertDontSee('Different Document Type')
            ->assertDontSee('Different Office')
            ->assertSee('125.50');

        $export = $this->get(route('dashboard.export', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = UploadedFile::fake()->createWithContent('export.xlsx', $export->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(1, $sheet->getCell('B2')->getValue());
        $this->assertSame(125.5, $sheet->getCell('B3')->getValue());
        $this->assertSame('Matching Office Transaction', $sheet->getCell('B9')->getValue());
        $this->assertSame('0310400100001000', $sheet->getCell('G9')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('G9')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('H9')->getDataType());
        $this->assertSame(9, $sheet->getHighestDataRow());
    }

    public function test_report_filters_visual_summary_and_exports_the_same_visible_records(): void
    {
        $attributes = [
            'rc_code' => 'RC-01',
            'particulars' => 'Transaction details',
            'activity_code' => 'ACT-01',
            'head_incharge' => 'Head Name',
            'date_created' => now(),
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief',
            'office' => 'Finance Office',
            'pap' => '00123456789012345678',
            'transaction_type' => 'Payment',
            'amount' => '125.50',
            'email' => auth()->user()->email,
        ];
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT1', 'payee' => '=Formula, Payee']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT2', 'payee' => 'Other PAP', 'pap' => 'OTHER-PAP', 'amount' => '75.00']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT3', 'payee' => 'Other Type', 'transaction_type' => 'Travel', 'amount' => '50.00']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT4', 'payee' => 'Other Office', 'office' => 'Operations Office', 'amount' => '20.00']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT5', 'payee' => 'Other Encoder', 'email' => 'another@example.org', 'amount' => '999.00']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-REPORT6', 'payee' => 'Private Record', 'office' => 'Private Office', 'pap' => 'PRIVATE-PAP', 'transaction_type' => 'Private Type', 'email' => 'another@example.org']);

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Private Office')
            ->assertSee('PRIVATE-PAP')
            ->assertSee('Private Type')
            ->assertDontSee('Transaction report summary')
            ->assertDontSee('Export CSV')
            ->assertDontSee('Print summary');

        foreach (['csv', 'xlsx'] as $format) {
            $this->from(route('reports.index'))
                ->get(route('reports.export', ['format' => $format]))
                ->assertRedirect(route('reports.index'))
                ->assertSessionHasErrors('filters');
        }

        $filters = ['office' => 'Finance Office', 'pap' => '00123456789012345678', 'document_type' => 'Payment'];
        $this->get(route('reports.index', $filters))
            ->assertOk()
            ->assertSee('Transaction report summary')
            ->assertSee('1,124.50')
            ->assertDontSee('Other Encoder')
            ->assertSee('Payment: 2 of 2 transactions')
            ->assertSee('Print summary')
            ->assertSee('Export CSV')
            ->assertSee('Export Excel');

        $this->get(route('reports.index', ['office' => 'Finance Office', 'pap' => '00123456789012345678']))
            ->assertOk()
            ->assertSee('Payment: 2 of 3 transactions')
            ->assertSee('Travel: 1 of 3 transactions')
            ->assertSee('1,174.50');

        $csv = $this->get(route('reports.export', ['format' => 'csv'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csv);
        rewind($handle);
        $this->assertSame('ORS No.', fgetcsv($handle, null, ',', '"', '')[0]);
        $row = fgetcsv($handle, null, ',', '"', '');
        $this->assertSame('ORS-REPORT1', $row[0]);
        $this->assertSame("'=Formula, Payee", $row[1]);
        $this->assertSame('00123456789012345678', $row[6]);
        $this->assertSame('Other Encoder', fgetcsv($handle, null, ',', '"', '')[1]);
        $this->assertFalse(fgetcsv($handle, null, ',', '"', ''));
        fclose($handle);

        $excel = $this->get(route('reports.export', ['format' => 'xlsx'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = UploadedFile::fake()->createWithContent('report.xlsx', $excel->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(2, $sheet->getCell('B2')->getValue());
        $this->assertSame(1124.5, $sheet->getCell('B3')->getValue());
        $this->assertSame('ORS-REPORT1', $sheet->getCell('A9')->getValue());
        $this->assertSame('00123456789012345678', $sheet->getCell('G9')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('G9')->getDataType());
        $this->assertSame('Other Encoder', $sheet->getCell('B10')->getValue());
        $this->assertSame(10, $sheet->getHighestDataRow());

        $this->get(route('reports.index', ['office' => 'Missing Office']))
            ->assertOk()
            ->assertSee('No transactions match these filters.');
        $this->get(route('reports.export', ['format' => 'pdf']))->assertNotFound();

        $this->actingAs(User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]))
            ->get(route('reports.index', $filters))
            ->assertOk()
            ->assertSee('Payment: 2 of 2 transactions')
            ->assertSee('Private Office')
            ->assertSee('1,124.50');
        $adminCsv = $this->get(route('reports.export', ['format' => 'csv'] + $filters))->streamedContent();
        $this->assertStringContainsString('Other Encoder', $adminCsv);
    }

    public function test_report_date_filters_are_inclusive_and_apply_to_both_exports(): void
    {
        $attributes = [
            'payee' => 'Date report payee',
            'office' => 'Date Office',
            'rc_code' => 'RC-01',
            'particulars' => 'Transaction details',
            'pap' => 'DATE-PAP',
            'activity_code' => 'ACT-01',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief',
            'transaction_type' => 'Payment',
            'amount' => '10.00',
            'email' => 'another@example.org',
        ];
        foreach ([
            'BEFORE' => '2026-03-09 23:59:59',
            'START' => '2026-03-10 00:00:00',
            'END' => '2026-03-12 23:59:59',
            'AFTER' => '2026-03-13 00:00:00',
        ] as $id => $date) {
            OrsRecord::create([...$attributes, 'id_no' => 'ORS-'.$id, 'date_created' => $date]);
        }
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-OTHER',
            'office' => 'Another Office',
            'date_created' => '2026-03-11 12:00:00',
            'amount' => '999.00',
        ]);

        $filters = ['office' => 'Date Office', 'start_date' => '2026-03-10', 'end_date' => '2026-03-12'];
        $this->get(route('reports.index', $filters))
            ->assertOk()
            ->assertSee('Payment: 2 of 2 transactions')
            ->assertSee('20.00')
            ->assertSee('2026-03-10')
            ->assertSee('2026-03-12')
            ->assertSee('start_date=2026-03-10', false)
            ->assertDontSee('ORS-START');

        $csv = $this->get(route('reports.export', ['format' => 'csv'] + $filters))->assertOk()->streamedContent();
        $this->assertStringContainsString('ORS-START', $csv);
        $this->assertStringContainsString('ORS-END', $csv);
        $this->assertStringNotContainsString('ORS-BEFORE', $csv);
        $this->assertStringNotContainsString('ORS-AFTER', $csv);
        $this->assertStringNotContainsString('ORS-OTHER', $csv);

        $excel = $this->get(route('reports.export', ['format' => 'xlsx'] + $filters))->assertOk();
        $file = UploadedFile::fake()->createWithContent('dated-report.xlsx', $excel->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(2, $sheet->getCell('B2')->getValue());
        $this->assertSame('2026-03-10', $sheet->getCell('B7')->getValue());
        $this->assertSame('2026-03-12', $sheet->getCell('B8')->getValue());
        $this->assertSame('ORS-START', $sheet->getCell('A11')->getValue());
        $this->assertSame('ORS-END', $sheet->getCell('A12')->getValue());
        $this->assertSame(12, $sheet->getHighestDataRow());

        $this->get(route('reports.index', ['office' => 'Date Office', 'start_date' => '2026-03-12']))
            ->assertOk()->assertSee('Payment: 2 of 2 transactions');
        $this->get(route('reports.index', ['office' => 'Date Office', 'end_date' => '2026-03-10']))
            ->assertOk()->assertSee('Payment: 2 of 2 transactions');

        foreach ([['start_date' => '2026-03-12', 'end_date' => '2026-03-10'], ['end_date' => 'invalid']] as $invalid) {
            $this->from(route('reports.index'))->get(route('reports.index', $invalid))
                ->assertRedirect(route('reports.index'))->assertSessionHasErrors('end_date');
            $this->from(route('reports.index'))->get(route('reports.export', ['format' => 'csv'] + $invalid))
                ->assertRedirect(route('reports.index'))->assertSessionHasErrors('end_date');
        }
    }

    public function test_dashboard_and_export_limit_records_and_filter_options_to_the_encoder_unless_admin(): void
    {
        $this->createProductionTrackingTable();
        $attributes = [
            'rc_code' => 'RC-01',
            'particulars' => 'Transaction details',
            'activity_code' => 'ACT-01',
            'head_incharge' => 'Head Name',
            'date_created' => now(),
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief',
        ];
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-OWN001',
            'payee' => 'Own dashboard record',
            'office' => 'Own Office',
            'pap' => 'OWN-PAP',
            'transaction_type' => 'Own Type',
            'amount' => '100.00',
            'email' => auth()->user()->email,
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-OTHER1',
            'payee' => 'Other dashboard record',
            'office' => 'Other Office',
            'pap' => 'OTHER-PAP',
            'transaction_type' => 'Other Type',
            'amount' => '250.00',
            'email' => 'other-user@example.org',
        ]);
        DB::table('production.ors_records')->insert([
            ['id_no' => 'ORS-OWN001', 'encoded_at' => '2026-12-01', 'released_at' => null],
            ['id_no' => 'ORS-OTHER1', 'encoded_at' => '2026-12-01', 'released_at' => '2026-12-02'],
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Own dashboard record')
            ->assertDontSee('Other dashboard record')
            ->assertDontSee('Other Office')
            ->assertDontSee('OTHER-PAP')
            ->assertDontSee('Other Type')
            ->assertSee('100.00')
            ->assertSee('Search transactions')
            ->assertSee('Export summary and filtered Excel')
            ->assertDontSee('id="office"', false)
            ->assertDontSee('id="pap"', false)
            ->assertDontSee('id="document_type"', false)
            ->assertDontSee('Budget processing completeness')
            ->assertDontSee('<progress id="received_count"', false)
            ->assertDontSee('<progress id="complete_count"', false);

        $this->get(route('dashboard', ['office' => 'Other Office']))
            ->assertOk()
            ->assertDontSee('Other dashboard record')
            ->assertSee('No transactions match these filters.');

        $export = $this->get(route('dashboard.export'))->assertOk();
        $file = UploadedFile::fake()->createWithContent('own-export.xlsx', $export->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(1, $sheet->getCell('B2')->getValue());
        $this->assertSame(100.0, $sheet->getCell('B3')->getValue());
        $this->assertSame('Own dashboard record', $sheet->getCell('B9')->getValue());
        $this->assertSame(9, $sheet->getHighestDataRow());

        $export = $this->get(route('dashboard.export', ['office' => 'Other Office']))->assertOk();
        $file = UploadedFile::fake()->createWithContent('filtered-export.xlsx', $export->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(0, $sheet->getCell('B2')->getValue());
        $this->assertSame(8, $sheet->getHighestDataRow());

        $this->actingAs(User::factory()->create(['approval_status' => 'approved']));
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No transactions match these filters.')
            ->assertDontSee('Own dashboard record')
            ->assertDontSee('Other dashboard record');

        $this->actingAs(User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]));
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Own dashboard record')
            ->assertSee('Other dashboard record')
            ->assertSee('Other Office')
            ->assertSee('OTHER-PAP')
            ->assertSee('Other Type')
            ->assertSee('350.00')
            ->assertSee('Apply filters')
            ->assertSee('Budget processing completeness')
            ->assertSee('Filtered transaction summary')
            ->assertSee('<progress id="complete_count" value="1" max="2">50%</progress>', false);

        $export = $this->get(route('dashboard.export'))->assertOk();
        $file = UploadedFile::fake()->createWithContent('admin-export.xlsx', $export->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame(2, $sheet->getCell('B2')->getValue());
        $this->assertSame(350.0, $sheet->getCell('B3')->getValue());
        $this->assertSame('Own dashboard record', $sheet->getCell('B9')->getValue());
        $this->assertSame('Other dashboard record', $sheet->getCell('B10')->getValue());
    }

    public function test_dashboard_matches_production_tracking_details_by_id_no(): void
    {
        $this->createProductionTrackingTable();
        $attributes = [
            'office' => 'Sample Office',
            'rc_code' => 'RC-01',
            'particulars' => 'Sample particulars',
            'pap' => 'PAP-01',
            'amount' => '100.00',
            'activity_code' => 'ACT-01',
            'head_incharge' => 'Head Name',
            'date_created' => '2026-12-20 10:00:00',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief',
            'email' => auth()->user()->email,
        ];
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-MATCH', 'payee' => 'Matched record']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-MISSING', 'payee' => 'Unmatched record']);
        OrsRecord::create([...$attributes, 'id_no' => 'ORS-PARTIAL', 'payee' => 'Partial record']);
        DB::table('production.ors_records')->insert([
            'id_no' => 'ORS-MATCH',
            'status' => 'Released',
            'encoded_at' => '2026-12-01 09:00:00',
            'released_at' => '2026-12-02 10:00:00',
            'norsa_received_at' => '2026-12-03 11:00:00',
            'norsa_released_at' => '2026-12-04 12:00:00',
            'received_by' => 'Receiver <Name>',
        ]);
        DB::table('production.ors_records')->insert(['id_no' => 'ORS-PARTIAL', 'status' => 'Pending']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'ORS-PARTIAL', 'Partial record', 'Pending', '<td>-</td>',
                'ORS-MISSING', 'Unmatched record', '<td>-</td>', '<td>-</td>',
                '<td>-</td>', '<td>-</td>', '<td>-</td>', '<td>-</td>',
                'ORS-MATCH', 'Matched record',
                'Released', '2026-12-01 09:00:00', '2026-12-02 10:00:00',
                '2026-12-03 11:00:00', '2026-12-04 12:00:00', 'Receiver &lt;Name&gt;',
            ], false)
            ->assertSee('ORS Status')
            ->assertSee('Received By');

        DB::table('production.ors_records')->insert(['id_no' => 'ORS-MATCH']);
        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('Production ORS records contain duplicate id_no values.');
        $this->get(route('dashboard'));
    }

    public function test_dashboard_completeness_and_search_use_all_filtered_records(): void
    {
        $this->createProductionTrackingTable();
        $attributes = [
            'office' => 'Budget Office',
            'rc_code' => 'RC-01',
            'particulars' => 'Sample particulars',
            'pap' => 'PAP-01',
            'amount' => '100.00',
            'activity_code' => 'ACT-01',
            'head_incharge' => 'Head Name',
            'date_created' => '2026-12-20 10:00:00',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief',
            'email' => auth()->user()->email,
        ];
        for ($i = 0; $i < 27; $i++) {
            OrsRecord::create([
                ...$attributes,
                'id_no' => sprintf('ORS-VIS-%02d', $i),
                'payee' => $i === 2 ? 'Unique Search' : 'Other Payee',
                'office' => $i === 26 ? 'Other Office' : 'Budget Office',
            ]);
        }
        DB::table('production.ors_records')->insert([
            ['id_no' => 'ORS-VIS-00', 'encoded_at' => '2026-12-01', 'released_at' => null],
            ['id_no' => 'ORS-VIS-01', 'encoded_at' => null, 'released_at' => '2026-12-02'],
            ['id_no' => 'ORS-VIS-02', 'encoded_at' => '2026-12-01', 'released_at' => '2026-12-02'],
            ['id_no' => 'ORS-VIS-03', 'encoded_at' => '', 'released_at' => ''],
        ]);

        $this->get(route('dashboard', ['office' => 'Budget Office']))
            ->assertOk()
            ->assertSee('<progress id="received_count" value="2" max="26">7.7%</progress>', false)
            ->assertSee('<progress id="released_count" value="2" max="26">7.7%</progress>', false)
            ->assertSee('<progress id="complete_count" value="1" max="26">3.8%</progress>', false)
            ->assertDontSee('ORS-VIS-00');

        $filters = ['office' => 'Budget Office', 'search' => 'Unique Search'];
        $this->get(route('dashboard', $filters))
            ->assertOk()
            ->assertSee('ORS-VIS-02')
            ->assertDontSee('ORS-VIS-01')
            ->assertSee('<progress id="received_count" value="1" max="1">100%</progress>', false)
            ->assertSee('<progress id="complete_count" value="1" max="1">100%</progress>', false)
            ->assertSee('name="search" value="Unique Search"', false);

        $export = $this->get(route('dashboard.export', $filters))->assertOk();
        $file = UploadedFile::fake()->createWithContent('search-export.xlsx', $export->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame('ORS-VIS-02', $sheet->getCell('A9')->getValue());
        $this->assertSame(9, $sheet->getHighestDataRow());

        $this->get(route('dashboard', ['search' => 'not found']))
            ->assertOk()
            ->assertSee('No transactions match these filters.')
            ->assertSee('<progress id="complete_count" value="0" max="1">0%</progress>', false)
            ->assertSee('0 / 0 (0%)');
    }

    private function createProductionTrackingTable(): void
    {
        if (! collect(DB::select('PRAGMA database_list'))->contains('name', 'production')) {
            DB::statement("ATTACH DATABASE ':memory:' AS production");
        }
        DB::statement('CREATE TABLE IF NOT EXISTS production.ors_records (
            id_no TEXT, status TEXT, encoded_at TEXT, released_at TEXT,
            norsa_received_at TEXT, norsa_released_at TEXT, received_by TEXT
        )');
    }

    public function test_database_lookups_populate_options_without_contacting_google_sheets(): void
    {
        config(['services.ors_lookup.endpoint' => 'https://script.google.com/macros/s/test/exec']);
        Http::fake();
        LookupSetting::create([
            'category' => 'office',
            'code' => 'FS-AD',
            'label' => 'Accounting Division',
            'sub_value' => '001',
        ]);
        LookupSetting::create([
            'category' => 'office',
            'code' => 'INACTIVE',
            'label' => 'Inactive Office',
            'is_active' => false,
        ]);
        LookupSetting::create([
            'category' => 'uacs',
            'code' => '5020201002',
            'label' => 'TRAVELLING EXPENSES',
        ]);
        OrsChecklist::create([
            'transaction_type' => 'Payment Processing',
            'requirements' => ['Original invoice', 'Approved request'],
        ]);
        OrsChecklist::create([
            'transaction_type' => 'Inactive Transaction',
            'requirements' => ['Inactive document'],
            'is_active' => false,
        ]);

        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('value="FS-AD"', false)
            ->assertSee('Accounting Division')
            ->assertSee('value="5020201002"', false)
            ->assertSee('5020201002 - TRAVELLING EXPENSES')
            ->assertSee('selectedOption.textContent = selectedOption.dataset.code;', false)
            ->assertSee('Payment Processing')
            ->assertSee('Original invoice')
            ->assertDontSee('Inactive Office')
            ->assertDontSee('Inactive Transaction')
            ->assertDontSee('Google Sheets');

        $this->get(route('ors.gass'))
            ->assertOk()
            ->assertDontSee('Google Sheets');
        Http::assertNothingSent();
    }

    public function test_printed_checklist_uses_database_requirements_and_record_receiving_id(): void
    {
        OrsChecklist::create([
            'transaction_type' => 'Payment Processing',
            'requirements' => ['Original invoice', 'Approved request'],
        ]);
        $record = OrsRecord::create([
            'id_no' => 'ORS-00001',
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample particulars',
            'pap' => '310400100001000',
            'amount' => '1250.50',
            'activity_code' => 'ACT-2026-01',
            'date_created' => now(),
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'transaction_type' => 'Payment Processing',
            'email' => auth()->user()->email,
            'submission_id' => (string) Str::uuid(),
        ]);

        $this->get(route('ors.print', ['record' => $record, 'type' => 'checklist']))
            ->assertOk()
            ->assertSee('Original invoice')
            ->assertSee('Approved request')
            ->assertDontSee('Travel authority')
            ->assertSee('Receiving Control #:')
            ->assertSee('ORS-00001');
    }

    public function test_saved_records_have_printable_ors_checklist_and_dv_templates(): void
    {
        OrsChecklist::create([
            'transaction_type' => 'Payment',
            'requirements' => ['Approved request'],
        ]);
        $record = OrsRecord::create([
            'id_no' => 'ORS-00001',
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample ORS particulars',
            'pap' => '310400100001000',
            'object_code' => '5020101000',
            'amount' => '1250.50',
            'activity_code' => 'ACT-2026-01',
            'head_incharge' => 'Head Name',
            'date_created' => now(),
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'SERIAL-001',
            'fund_cluster' => '01101101',
            'transaction_type' => 'Payment',
            'email' => auth()->user()->email,
            'submission_id' => (string) Str::uuid(),
        ]);

        $orsPrint = $this->get(route('ors.print', ['record' => $record, 'type' => 'ors']))
            ->assertOk()
            ->assertSee('OBLIGATION REQUEST AND STATUS')
            ->assertSee('CHECKLIST OF REQUIREMENTS')
            ->assertSee('ORS-00001')
            ->assertSee('Activity Code: ACT-2026-01')
            ->assertSee('Charges to appropriation/allotment are necessary, lawful and under my direct supervision; and supporting documents valid, proper and legal')
            ->assertSee('Head Name')
            ->assertSee('Date :</b><span></span>', false)
            ->assertSee('Allotment available and obligated for the purpose/adjustment necessary as indicated above')
            ->assertSee('data=ORS-00001', false);
        $this->assertSame(3, substr_count($orsPrint->getContent(), 'OBLIGATION REQUEST AND STATUS'));
        $singleOrsPrint = $this->get(route('ors.print', ['record' => $record, 'type' => 'single-ors']))
            ->assertOk()
            ->assertSee('Sample Payee')
            ->assertSee('Activity Code: ACT-2026-01')
            ->assertSee('Head Name');
        $this->assertSame(1, substr_count($singleOrsPrint->getContent(), 'OBLIGATION REQUEST AND STATUS'));
        $dvPrint = $this->get(route('ors.print', ['record' => $record, 'type' => 'dv']))
            ->assertOk()
            ->assertSee('DISBURSEMENT VOUCHER')
            ->assertSee('Appendix 32')
            ->assertSee('class="dv-sheet"', false)
            ->assertSee('Mode of<br>Payment', false)
            ->assertSee('Amount Due')
            ->assertSee('1,250.50')
            ->assertSee('Head, Accounting Unit/Authorized Representative')
            ->assertSee('ORS/BURS No.: <span style="font-weight: bold;">ORS-00001</span>', false)
            ->assertSee('.dv-payee-val { font-weight: bold; text-align: left;', false)
            ->assertDontSee('01101101')
            ->assertDontSee($record->date_created->format('m/d/Y'))
            ->assertDontSee('DV No. : ORS-00001');
        $this->assertSame(3, substr_count($dvPrint->getContent(), 'class="dv-sheet"'));
        $this->assertSame(3, substr_count($dvPrint->getContent(), '<div class="dv-fund-val"></div>'));
        $this->assertSame(3, substr_count($dvPrint->getContent(), '<div>Date :</div>'));
        $this->assertSame(3, substr_count($dvPrint->getContent(), '<div>DV No. :</div>'));
        $this->get(route('ors.print', ['record' => $record, 'type' => 'checklist']))
            ->assertOk()
            ->assertSee('CHECKLIST OF REQUIREMENTS')
            ->assertSee('class="cl-header-table"', false)
            ->assertSee('class="cl-qr-section"', false)
            ->assertSee('.cl-sheet { width: 210mm; height: 297mm;', false)
            ->assertSee('Type of Document');
        $this->withSession(['savedRecordId' => $record->getKey()])
            ->get(route('ors.index'))
            ->assertOk()
            ->assertSee('<div class="sig-row"><span class="sig-label">Printed Name</span><span class="sig-colon">:</span><div class="sig-line"><input id="head_incharge" name="head_incharge" type="text" value="" maxlength="255" required></div></div>', false)
            ->assertDontSee('<label for="head_incharge">Head/In-Charge</label>', false)
            ->assertSee(route('ors.print', ['record' => $record, 'type' => 'single-ors']))
            ->assertSee('ORS + Checklist')
            ->assertSee('Checklist A4')
            ->assertSee(route('ors.print', ['record' => $record, 'type' => 'ors']));
    }

    public function test_gass_records_are_paginated_and_uploaded_batch_printing_is_scoped(): void
    {
        $recordIds = [];
        for ($i = 1; $i <= 51; $i++) {
            $record = OrsRecord::create([
                'id_no' => sprintf('GASS-%05d', $i),
                'payee' => 'GASS Payee '.$i,
                'office' => 'GASS Office',
                'rc_code' => 'FS-GASS',
                'particulars' => 'GASS transaction '.$i,
                'pap' => '310400100018000',
                'amount' => '500.00',
                'activity_code' => 'ACT-GASS',
                'head_incharge' => 'Director Name',
                'date_created' => now(),
                'head_position' => 'Director IV',
                'budget_chief' => 'Budget Chief',
                'designation' => 'Chief Administrative Officer',
                'email' => auth()->user()->email,
                'submission_id' => (string) Str::uuid(),
            ]);
            $recordIds[] = $record->getKey();
        }

        $this->get(route('ors.gass'))
            ->assertOk()
            ->assertSee('Total checklists:</b> 51', false)
            ->assertSee('GASS-00051')
            ->assertDontSee('GASS-00001');

        $response = $this->withSession(['gassPrintRecordIds' => [$recordIds[0]]])
            ->get(route('ors.gass', ['printChecklists' => 1]))
            ->assertOk()
            ->assertSee('GASS-00001')
            ->assertSee('window.print');

        $this->assertSame(1, substr_count($response->getContent(), 'class="cl-sheet"'));
    }

    public function test_gass_records_are_visible_only_to_the_user_who_encoded_them(): void
    {
        $firstUser = auth()->user();
        $secondUser = User::factory()->create([
            'approval_status' => 'approved',
            'email' => 'second-gass-user@example.org',
        ]);

        $firstRecord = OrsRecord::create([
            'id_no' => 'GASS-00001',
            'payee' => 'First User Payee',
            'office' => 'GASS Office',
            'rc_code' => 'FS-GASS',
            'particulars' => 'First user transaction',
            'pap' => '310400100018000',
            'amount' => '500.00',
            'activity_code' => 'ACT-GASS',
            'head_incharge' => 'Director Name',
            'date_created' => now(),
            'head_position' => 'Director IV',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'email' => $firstUser->email,
            'submission_id' => (string) Str::uuid(),
        ]);
        OrsRecord::create([
            'id_no' => 'GASS-00002',
            'payee' => 'Second User Payee',
            'office' => 'GASS Office',
            'rc_code' => 'FS-GASS',
            'particulars' => 'Second user transaction',
            'pap' => '310400100018000',
            'amount' => '500.00',
            'activity_code' => 'ACT-GASS',
            'head_incharge' => 'Director Name',
            'date_created' => now(),
            'head_position' => 'Director IV',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'email' => $secondUser->email,
            'submission_id' => (string) Str::uuid(),
        ]);

        $this->actingAs($secondUser)
            ->get(route('ors.gass'))
            ->assertOk()
            ->assertSee('Second User Payee')
            ->assertDontSee('First User Payee');

        $this->actingAs($secondUser)
            ->withSession(['gassPrintRecordIds' => [$firstRecord->getKey()]])
            ->get(route('ors.gass', ['printChecklists' => 1]))
            ->assertOk()
            ->assertDontSee('First User Payee')
            ->assertDontSee('window.print');

        $this->actingAs($secondUser)
            ->get(route('ors.print', ['record' => $firstRecord, 'type' => 'checklist']))
            ->assertNotFound();
    }

    public function test_gass_template_download_and_excel_upload_use_gass_ids(): void
    {
        $template = $this->get(route('ors.gass.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = UploadedFile::fake()->createWithContent('gass.xlsx', $template->streamedContent());
        $spreadsheet = (new Xlsx)->load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $this->assertSame('Payee', $sheet->getCell('A1')->getValue());
        $this->assertSame('310400100018000', $sheet->getCell('E2')->getValue());
        $this->assertSame('01101101', $sheet->getCell('N2')->getValue());
        foreach (['E', 'F', 'N'] as $column) {
            $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle($column)->getNumberFormat()->getFormatCode());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell($column.'2')->getDataType());
        }
        $sheet->setCellValue('C2', 'GASS Office');
        (new XlsxWriter($spreadsheet))->save($file->getRealPath());

        OrsRecord::create([
            'id_no' => 'GASS-OLD001',
            'payee' => 'Earlier GASS record',
            'office' => 'GASS Office',
            'rc_code' => 'FS-GASS',
            'particulars' => 'Earlier transaction',
            'pap' => '310400100018000',
            'amount' => '500.00',
            'activity_code' => 'ACT-GASS-OLD',
            'head_incharge' => 'Director Name',
            'date_created' => now(),
            'head_position' => 'Director IV',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'GASS-OLD001',
            'fund_cluster' => '01101101',
            'transaction_type' => 'Subsidy',
            'email' => auth()->user()->email,
            'submission_id' => (string) Str::uuid(),
        ]);

        $uploadStartedAt = now()->subSeconds(2);
        $this->post(route('ors.gass.import'), [
            'file' => $file,
        ])->assertRedirect(route('ors.gass', ['printChecklists' => 1]))
            ->assertSessionHas('success', 'Uploaded 1 GASS records.');

        $this->assertDatabaseHas('ors_records', [
            'id_no' => 'GASS-00002',
            'payee' => 'JUAN DELA CRUZ',
            'pap' => '310400100018000',
            'object_code' => '5021499000',
            'fund_cluster' => '01101101',
            'email' => auth()->user()->email,
        ]);
        $printResponse = $this->get(route('ors.gass', ['printChecklists' => 1]))
            ->assertOk()
            ->assertSee('CHECKLIST OF REQUIREMENTS')
            ->assertSee('GASS-00002')
            ->assertSee('window.print')
            ->assertDontSee('class="ors-sheet"', false)
            ->assertSee('@page { size: A4 portrait; margin: 0; }', false)
            ->assertSee('width: 210mm; height: 297mm;', false);
        $this->assertSame(1, substr_count($printResponse->getContent(), 'class="cl-sheet"'));
        $this->assertStringNotContainsString('data=GASS-OLD001', $printResponse->getContent());
        $record = OrsRecord::query()->where('id_no', 'GASS-00002')->firstOrFail();
        $this->assertSame(now()->toDateString(), $record->date_created->toDateString());
        $this->assertTrue($record->date_created->greaterThanOrEqualTo($uploadStartedAt));
        $this->get(route('ors.gass'))
            ->assertOk()
            ->assertSee('GASS-00002')
            ->assertSee('GASS-OLD001')
            ->assertSee('Print Uploaded Batch (1)')
            ->assertDontSee('Encoder email')
            ->assertDontSee('name="email"', false);
        $this->get(route('ors.gass', ['printChecklists' => 1]))
            ->assertOk()
            ->assertSee('Receiving Control #:')
            ->assertSee('GASS-00002')
            ->assertSee('data=GASS-00002', false);
    }

    public function test_gass_csv_upload_preserves_codes_and_rejects_scientific_notation_atomically(): void
    {
        $this->createProductionTrackingTable();
        $headers = "Payee,RC Code,Office,Particulars,MFO/PAP,UACS Code,Amount,Activity Code,Head Incharge,Head Position,Budget Chief,Designation,Serial No,Fund Cluster,Transaction Type,Allotment Type,Expense Class\n";
        $valid = "Payee,RC,Office,Details,00123456789012345678,0005021499000,10,ACT,Head,Director,Chief,Director,,,,,\n";
        $invalid = "Other,RC,Office,Details,3.104E+14,5.02E+9,10,ACT,Head,Director,Chief,Director,,,,,\n";
        $this->post(route('ors.gass.import'), [
            'file' => UploadedFile::fake()->createWithContent('gass.csv', $headers.$valid.$invalid),
        ])->assertSessionHasErrors(['file']);
        $this->assertDatabaseCount('ors_records', 0);

        $this->post(route('ors.gass.import'), [
            'file' => UploadedFile::fake()->createWithContent('gass.csv', $headers.$valid),
        ])->assertRedirect(route('ors.gass', ['printChecklists' => 1]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ors_records', ['pap' => '00123456789012345678', 'object_code' => '0005021499000']);
        $this->get(route('dashboard'))->assertSee('00123456789012345678')->assertSee('0005021499000');
        $this->get(route('ors.index'))->assertSee('00123456789012345678')->assertSee('0005021499000');
    }

    public function test_gass_excel_upload_rejects_numeric_code_cells(): void
    {
        $template = $this->get(route('ors.gass.template'));
        $file = UploadedFile::fake()->createWithContent('template.xlsx', $template->streamedContent());
        $workbook = (new Xlsx)->load($file->getRealPath());
        $sheet = $workbook->getActiveSheet();
        $sheet->setCellValue('C2', 'GASS Office');
        $sheet->setCellValueExplicit('E2', 310400100018000, DataType::TYPE_NUMERIC);
        (new XlsxWriter($workbook))->save($file->getRealPath());

        $this->post(route('ors.gass.import'), ['file' => $file])->assertSessionHasErrors(['file']);
        $this->assertDatabaseCount('ors_records', 0);
    }

    public function test_manual_entry_rejects_scientific_notation_in_codes(): void
    {
        $this->post(route('ors.store'), [
            'submission_id' => (string) Str::uuid(),
            'payee' => 'Payee',
            'office' => 'Office',
            'rc_code' => 'RC',
            'particulars' => 'Details',
            'pap' => '3.104E+14',
            'object_code' => '5.02E+9',
            'amount' => '10',
            'activity_code' => 'ACT',
            'head_incharge' => 'Head',
            'head_position' => 'Director',
            'budget_chief' => 'Chief',
            'designation' => 'Director',
        ])->assertSessionHasErrors(['pap', 'object_code']);
        $this->assertDatabaseCount('ors_records', 0);
    }

    public function test_ps_expense_class_does_not_require_activity_code(): void
    {
        $payload = [
            'submission_id' => (string) Str::uuid(),
            'payee' => 'PS Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'PS particulars',
            'pap' => '310400100001000',
            'object_code' => '5020101000',
            'amount' => '500.00',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'transaction_type' => 'Payment',
            'allotment_class' => 'CURRENT',
            'expense_class' => 'PS',
        ];

        $this->post(route('ors.store'), $payload)
            ->assertRedirect(route('ors.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ors_records', [
            'payee' => 'PS Payee',
            'expense_class' => 'PS',
            'activity_code' => '',
        ]);
    }

    public function test_approved_user_email_is_saved_automatically_and_retry_is_safe(): void
    {
        $payload = [
            'submission_id' => (string) Str::uuid(),
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample ORS particulars',
            'pap' => '310400100001000',
            'object_code' => '5020101000',
            'amount' => '1250.50',
            'activity_code' => 'ACT-2026-01',
            'email' => 'forged@example.org',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'SERIAL-001',
            'fund_cluster' => '01101101',
            'transaction_type' => 'Payment',
            'allotment_class' => 'CURRENT',
            'expense_class' => 'MOOE',
        ];

        $this->post(route('ors.store'), $payload)
            ->assertRedirect(route('ors.index'))
            ->assertSessionHas('success', 'Saved ORS record ORS-00001.');

        $this->assertDatabaseHas('ors_records', [
            'id_no' => 'ORS-00001',
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample ORS particulars',
            'pap' => '310400100001000',
            'object_code' => '5020101000',
            'amount' => '1250.50',
            'activity_code' => 'ACT-2026-01',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
            'serial_no' => 'SERIAL-001',
            'fund_cluster' => '01101101',
            'transaction_type' => 'Payment',
            'allotment_class' => 'CURRENT',
            'expense_class' => 'MOOE',
            'email' => auth()->user()->email,
        ]);
        $this->assertDatabaseCount('ors_records', 1);
        $this->assertNotNull(OrsRecord::firstOrFail()->date_created);

        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('ORS-00001')
            ->assertSee('1,250.50');

        $exportResponse = $this->get(route('ors.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = UploadedFile::fake()->createWithContent('export.xlsx', $exportResponse->streamedContent());
        $sheet = (new Xlsx)->load($file->getRealPath())->getActiveSheet();
        $this->assertSame('Sample Payee', $sheet->getCell('B2')->getValue());
        $this->assertSame('310400100001000', $sheet->getCell('F2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('F2')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('G2')->getDataType());
        OrsRecord::firstOrFail()->update(['payee' => '=2+2']);
        $export = $this->get(route('ors.export'));
        $file = UploadedFile::fake()->createWithContent('export.xlsx', $export->streamedContent());
        $cell = (new Xlsx)->load($file->getRealPath())->getActiveSheet()->getCell('B2');
        $this->assertSame('=2+2', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());

        $this->post(route('ors.store'), $payload)
            ->assertRedirect(route('ors.index'));
        $this->assertDatabaseCount('ors_records', 1);
    }

    public function test_invalid_amount_is_rejected_without_saving(): void
    {
        $payload = [
            'submission_id' => (string) Str::uuid(),
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample ORS particulars',
            'pap' => '310400100001000',
            'amount' => '0',
            'activity_code' => 'ACT-2026-01',
            'email' => 'encoder@example.org',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
        ];

        $this->from(route('ors.index'))
            ->post(route('ors.store'), $payload)
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('ors_records', 0);
    }

    public function test_record_email_uses_the_signed_in_user_even_if_a_request_email_is_submitted(): void
    {
        $payload = [
            'submission_id' => (string) Str::uuid(),
            'payee' => 'Sample Payee',
            'office' => 'Sample Office',
            'rc_code' => 'FS-AD',
            'particulars' => 'Sample ORS particulars',
            'pap' => '310400100001000',
            'amount' => '1250.50',
            'activity_code' => 'ACT-2026-01',
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
        ];

        $this->post(route('ors.store'), [...$payload, 'email' => 'not-an-email'])
            ->assertRedirect(route('ors.index'))
            ->assertSessionHas('success', 'Saved ORS record ORS-00001.');

        $this->assertDatabaseHas('ors_records', [
            'id_no' => 'ORS-00001',
            'email' => auth()->user()->email,
        ]);
    }

    public function test_pending_create_migration_adopts_an_existing_ors_table(): void
    {
        DB::table('migrations')
            ->where('migration', '2026_12_09_000000_create_ors_records_table')
            ->delete();

        $this->artisan('migrate')
            ->assertExitCode(0);

        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_000000_create_ors_records_table',
        ]);
        $this->assertDatabaseCount('ors_records', 0);
    }

    public function test_pending_migration_adds_submission_id_to_an_existing_legacy_table(): void
    {
        Schema::table('ors_records', function (Blueprint $table): void {
            $table->dropUnique(['submission_id']);
            $table->dropColumn('submission_id');
        });
        DB::table('migrations')
            ->where('migration', '2026_12_09_000000_create_ors_records_table')
            ->delete();

        $this->artisan('migrate')
            ->assertExitCode(0);

        $this->assertTrue(Schema::hasColumn('ors_records', 'submission_id'));
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_000000_create_ors_records_table',
        ]);
    }

    public function test_pending_username_migration_preserves_existing_users(): void
    {
        $user = User::factory()->create();
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
        DB::table('migrations')
            ->where('migration', '2026_12_09_000001_add_username_to_users_table')
            ->delete();

        $this->artisan('migrate')
            ->assertExitCode(0);

        $this->assertTrue(Schema::hasColumn('users', 'username'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
            'username' => null,
        ]);
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_000001_add_username_to_users_table',
        ]);
    }
}
