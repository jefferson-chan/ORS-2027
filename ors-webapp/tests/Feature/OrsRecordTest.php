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
            ->assertDontSee('Click here for GMS fund')
            ->assertDontSee('Click here for Support to Operations')
            ->assertDontSee('Click here for School Subsidies')
            ->assertDontSee('Export ORS Report');

        $this->assertSame(3, substr_count($home->getContent(), 'class="nav-btn"'));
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
            'pap' => 'PAP-01',
            'amount' => '125.50',
            'transaction_type' => 'Purchase Order',
            'submission_id' => (string) Str::uuid(),
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-DASH02',
            'payee' => 'Different Document Type',
            'office' => 'Finance Office',
            'pap' => 'PAP-01',
            'amount' => '50.00',
            'transaction_type' => 'Payment Voucher',
            'submission_id' => (string) Str::uuid(),
        ]);
        OrsRecord::create([
            ...$attributes,
            'id_no' => 'ORS-DASH03',
            'payee' => 'Different Office',
            'office' => 'Operations Office',
            'pap' => 'PAP-01',
            'amount' => '75.00',
            'transaction_type' => 'Purchase Order',
            'submission_id' => (string) Str::uuid(),
        ]);

        $filters = [
            'office' => 'Finance Office',
            'pap' => 'PAP-01',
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
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Transactions,1', $csv);
        $this->assertStringContainsString('"Total Amount",125.50', $csv);
        $this->assertStringContainsString('Matching Office Transaction', $csv);
        $this->assertStringNotContainsString('Different Document Type', $csv);
        $this->assertStringNotContainsString('Different Office', $csv);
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
            'email' => '',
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
            ->assertSee('Head, Accounting Unit/Authorized Representative');
        $this->assertSame(3, substr_count($dvPrint->getContent(), 'class="dv-sheet"'));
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

    public function test_gass_template_download_and_csv_upload_use_gass_ids(): void
    {
        $template = $this->get(route('ors.gass.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $template->streamedContent();
        $this->assertStringContainsString('"Payee","RC Code","Office","Particulars"', $csv);
        $this->assertStringContainsString('"=""310400100018000"""', $csv);
        $this->assertStringContainsString('"=""01101101"""', $csv);
        $this->assertStringNotContainsString('"Date"', $csv);
        $csv = str_replace('"FS-GASS","","Payment for GASS Subsidy"', '"FS-GASS","GASS Office","Payment for GASS Subsidy"', $csv);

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
            'file' => UploadedFile::fake()->createWithContent('gass.csv', $csv),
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
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Sample Payee', $exportResponse->streamedContent());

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
