<?php

namespace Tests\Feature;

use App\Models\OrsRecord;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrsRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_page_requires_a_login(): void
    {
        $this->get(route('ors.index'))
            ->assertRedirect(route('login'));
    }

    public function test_portal_home_redirects_guests_to_the_separate_login_page(): void
    {
        $this->get(route('home'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in with an authorized account');
    }

    public function test_guest_can_register_and_is_signed_in(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Create a new account');

        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'new-encoder@example.org',
            'password' => 'StrongPassword2026!',
            'password_confirmation' => 'StrongPassword2026!',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'new-encoder@example.org')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('new_encoder', $user->username);
        $this->assertTrue(Hash::check('StrongPassword2026!', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_short_or_unconfirmed_password(): void
    {
        User::factory()->create(['email' => 'existing@example.org']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'New Encoder',
                'username' => 'new_encoder',
                'email' => 'existing@example.org',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_signed_in_user_sees_the_portal_homepage_with_a_link_to_ors_records(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('ORS Template 2027')
            ->assertSee('Box B Signatory Reference')
            ->assertSee('Open ORS Records')
            ->assertSee(route('ors.index'));
    }

    public function test_signed_in_user_can_view_the_entry_form_and_all_columns(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('ors.index'))
            ->assertOk()
            ->assertSee('Create ORS record')
            ->assertSee('Allotment Class')
            ->assertSee('Fund Cluster');
    }

    public function test_signed_in_user_can_save_the_requested_fields_and_retry_safely(): void
    {
        $user = User::factory()->create(['email' => 'encoder@example.org']);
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

        $this->actingAs($user)
            ->post(route('ors.store'), $payload)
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

        $this->actingAs($user)
            ->get(route('ors.index'))
            ->assertOk()
            ->assertSee('ORS-00001')
            ->assertSee('1,250.50');

        $exportResponse = $this->actingAs($user)
            ->get(route('ors.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Sample Payee', $exportResponse->streamedContent());

        $this->actingAs($user)
            ->post(route('ors.store'), $payload)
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
            'head_incharge' => 'Head Name',
            'head_position' => 'Director',
            'budget_chief' => 'Budget Chief',
            'designation' => 'Chief Administrative Officer',
        ];

        $this->actingAs(User::factory()->create())
            ->from(route('ors.index'))
            ->post(route('ors.store'), $payload)
            ->assertSessionHasErrors('amount');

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
