<?php

namespace Tests\Feature;

use App\Models\OrsRecord;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrsRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_records_page(): void
    {
        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('Encoder Email')
            ->assertSee('ORS records and exports are visible to anyone');
    }

    public function test_guest_sees_public_portal_home_and_auth_pages_are_removed(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ORS Template 2027')
            ->assertSee('Public access')
            ->assertSee('Open ORS Records');

        $this->get('/login')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }

    public function test_public_portal_home_links_to_ors_records(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ORS Template 2027')
            ->assertSee('Box B Signatory Reference')
            ->assertSee('Open ORS Records')
            ->assertSee(route('ors.index'));
    }

    public function test_guest_can_view_the_entry_form_and_all_columns(): void
    {
        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('Create ORS record')
            ->assertSee('Allotment Class')
            ->assertSee('Fund Cluster');
    }

    public function test_guest_can_save_public_record_with_submitted_email_and_retry_safely(): void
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
            'email' => 'encoder@example.org',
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
            'email' => 'encoder@example.org',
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

    public function test_encoder_email_is_required_and_must_be_valid(): void
    {
        $this->from(route('ors.index'))
            ->post(route('ors.store'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $this->from(route('ors.index'))
            ->post(route('ors.store'), [])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('ors_records', 0);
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
