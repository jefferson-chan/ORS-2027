<?php

namespace Tests\Feature;

use App\Models\OrsChecklist;
use App\Models\OrsRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountAndChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_a_pending_account_and_pending_users_cannot_sign_in(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'encoder@example.org',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user = User::where('email', 'encoder@example.org')->firstOrFail();
        $this->assertSame('pending', $user->approval_status);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('a-strong-password', $user->password));

        $this->post(route('login.store'), [
            'login' => 'new_encoder',
            'password' => 'a-strong-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_initial_admin_can_be_bootstrapped_from_a_registered_account(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.org',
            'approval_status' => 'pending',
            'is_admin' => false,
        ]);

        $this->artisan('ors:make-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);

        Auth::logout();
        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('ors.index'));
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_only_administrators_can_approve_users_and_edit_checklists(): void
    {
        $regularUser = User::factory()->create(['approval_status' => 'approved']);
        $this->actingAs($regularUser);

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.checklists.index'))->assertForbidden();

        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        $pendingUser = User::factory()->create(['approval_status' => 'pending']);
        $this->actingAs($admin);
        $this->get(route('admin.checklists.index'))
            ->assertOk()
            ->assertSee('Edit ORS checklist requirements');

        $this->patch(route('admin.users.update', $pendingUser), [
            'approval_status' => 'approved',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $pendingUser->id,
            'approval_status' => 'approved',
        ]);

        $this->post(route('admin.checklists.store'), [
            'transaction_type' => 'Payment Processing',
            'requirements' => "Original invoice\nApproved request",
        ])->assertRedirect(route('admin.checklists.index'));

        $checklist = OrsChecklist::where('transaction_type', 'Payment Processing')->firstOrFail();
        $this->assertSame(['Original invoice', 'Approved request'], $checklist->requirements);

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
            ->assertSee('@page { size: A4 portrait;', false);

        $this->put(route('admin.checklists.update', $checklist), [
            'transaction_type' => 'Payment Processing',
            'requirements' => "Updated invoice\nApproval memo",
            'is_active' => '0',
        ])->assertRedirect(route('admin.checklists.index'));

        $this->assertSame(['Updated invoice', 'Approval memo'], $checklist->fresh()->requirements);
        $this->assertFalse($checklist->fresh()->is_active);
        $this->get(route('ors.index'))->assertDontSee('value="Payment Processing"', false);
        $this->get(route('ors.print', ['record' => $record, 'type' => 'checklist']))
            ->assertOk()
            ->assertSee('Updated invoice')
            ->assertSee('Approval memo');
    }

    public function test_guest_cannot_access_ors_data_or_exports(): void
    {
        $this->get(route('ors.index'))->assertRedirect(route('login'));
        $this->get(route('ors.export'))->assertRedirect(route('login'));
    }
}
