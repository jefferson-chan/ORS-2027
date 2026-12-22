<?php

namespace Tests\Feature;

use App\Models\OrsChecklist;
use App\Models\OrsRecord;
use App\Models\User;
use App\Notifications\AccountApproved;
use App\Notifications\AccountRequested;
use App\Services\OrsLookupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class AccountAndChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_request_and_approval_send_notifications(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'encoder@example.org',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'encoder@example.org')->firstOrFail();
        Notification::assertSentOnDemand(AccountRequested::class, function ($notification, $channels, $notifiable) use ($user) {
            return $notifiable->routes['mail'] === 'jefferson.delmo.31@gmail.com'
                && $notification->user->is($user);
        });

        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'rejected'])
            ->assertRedirect(route('admin.users.index'));
        Notification::assertNothingSentTo($user);

        $this->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'));
        Notification::assertSentTo($user, AccountApproved::class, function ($notification) use ($user) {
            return $notification->toMail($user)->from[0] === 'fs.bd@gmail.com';
        });

        $this->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'));
        Notification::assertSentToTimes($user, AccountApproved::class, 1);
    }

    public function test_account_notification_emails_are_rendered_and_addressed(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'encoder@example.org',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'encoder@example.org')->firstOrFail();
        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'));

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $request = $messages[0]->getOriginalMessage();
        $approval = $messages[1]->getOriginalMessage();
        $this->assertSame('jefferson.delmo.31@gmail.com', $request->getTo()[0]->getAddress());
        $this->assertSame('encoder@example.org', $approval->getTo()[0]->getAddress());
        $this->assertSame('fs.bd@gmail.com', $request->getFrom()[0]->getAddress());
        $this->assertSame('fs.bd@gmail.com', $approval->getFrom()[0]->getAddress());
        $this->assertStringContainsString('New Encoder', $request->getHtmlBody());
        $this->assertStringContainsString('approved', $approval->getHtmlBody());
        $this->assertStringNotContainsString('a-strong-password', $request->getHtmlBody());
    }

    public function test_mail_failure_does_not_undo_account_request_or_approval(): void
    {
        $transport = \Mockery::mock(TransportInterface::class);
        $transport->shouldReceive('send')->twice()->andThrow(new \RuntimeException('Mail unavailable'));
        Mail::mailer()->setSymfonyTransport($transport);

        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'encoder@example.org',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your account request was submitted, but the administrator could not be notified. Please contact an administrator.');

        $user = User::where('email', 'encoder@example.org')->firstOrFail();
        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'New Encoder has been approved. The approval email could not be sent; please contact the user directly.');
        $this->assertSame('approved', $user->fresh()->approval_status);
    }

    public function test_registration_requires_admin_review_before_access(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Encoder',
            'username' => 'new_encoder',
            'email' => 'encoder@example.org',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your account request was submitted and is awaiting administrator approval.');

        $user = User::where('email', 'encoder@example.org')->firstOrFail();
        $this->assertSame('pending', $user->approval_status);
        $this->assertSame('New Encoder', $user->full_name);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('a-strong-password', $user->password));
        $this->assertGuest();
        $this->get(route('ors.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'a-strong-password',
        ])->assertSessionHasErrors(['login' => 'Your account request is awaiting administrator approval.']);
        $this->assertGuest();
        $this->assertSame('pending', $user->fresh()->approval_status);

        $regularUser = User::factory()->create(['approval_status' => 'approved']);
        $this->actingAs($regularUser)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertForbidden();
        $this->assertSame('pending', $user->fresh()->approval_status);

        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('New Encoder')
            ->assertSee('encoder@example.org')
            ->assertSee('Pending');
        $this->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'));

        Auth::logout();
        $this->post(route('login.store'), [
            'login' => $user->username,
            'password' => 'a-strong-password',
        ])->assertRedirect(route('ors.index'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('ors.index'))->assertOk();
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

    public function test_admin_can_reject_and_later_approve_a_request(): void
    {
        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $user = User::factory()->create(['approval_status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'rejected'])
            ->assertRedirect(route('admin.users.index'));
        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Rejected');

        Auth::logout();
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Your account request was rejected. Contact an administrator.']);
        $this->assertGuest();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), ['approval_status' => 'approved'])
            ->assertRedirect(route('admin.users.index'));
        Auth::logout();
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('ors.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_be_created_from_the_terminal_and_sign_in_with_username(): void
    {
        $this->artisan('ors:create-admin', ['email' => 'admin@example.org'])
            ->expectsQuestion('Administrator password (at least 8 characters)', 'sample-pass-123')
            ->expectsQuestion('Confirm administrator password', 'sample-pass-123')
            ->assertExitCode(0);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertSame('approved', $admin->approval_status);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('sample-pass-123', $admin->password));

        $this->post(route('login.store'), [
            'login' => 'admin',
            'password' => 'sample-pass-123',
        ])->assertRedirect(route('ors.index'));
        $this->get(route('ors.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.checklists.index'))->assertOk();
    }

    public function test_create_admin_does_not_overwrite_an_existing_admin_username(): void
    {
        $user = User::factory()->create(['username' => 'admin', 'is_admin' => false]);
        $this->artisan('ors:create-admin', ['email' => 'new-admin@example.org'])
            ->assertExitCode(1);

        $this->assertFalse($user->fresh()->is_admin);
        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.org']);
    }

    public function test_create_admin_rejects_mismatched_passwords(): void
    {
        $this->artisan('ors:create-admin', ['email' => 'admin@example.org'])
            ->expectsQuestion('Administrator password (at least 8 characters)', 'sample-pass-123')
            ->expectsQuestion('Confirm administrator password', 'different-pass-123')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }

    public function test_seeder_adds_the_default_travel_checklists_without_overwriting_admin_edits(): void
    {
        $this->seed(DatabaseSeeder::class);

        $airlineChecklist = OrsChecklist::where(
            'transaction_type',
            'Airline Replenishment for DepEd Personnel',
        )->firstOrFail();
        $this->assertContains('ORS (3 Copies)', $airlineChecklist->requirements);
        $this->assertContains(
            'Boarding Pass (Electronic/Physical/Certification when the boarding pass is lost)',
            $airlineChecklist->requirements,
        );

        $trainingChecklist = OrsChecklist::where(
            'transaction_type',
            'Board and Lodging – Charge to Training',
        )->firstOrFail();
        $this->assertContains(
            'Duly Signed Contract (1 Original Copy) – with availability of fund',
            $trainingChecklist->requirements,
        );

        $admin = User::where('username', 'admin')->firstOrFail();
        $admin->update(['password' => 'custom-admin-password']);
        $trainingChecklist->update(['requirements' => ['Admin edited item']]);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(['Admin edited item'], $trainingChecklist->fresh()->requirements);
        $this->assertTrue(Hash::check('custom-admin-password', $admin->fresh()->password));
    }

    public function test_pending_and_rejected_users_cannot_access_an_existing_session(): void
    {
        $user = User::factory()->create(['approval_status' => 'pending']);
        $this->actingAs($user)
            ->get(route('ors.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'Your account request is awaiting administrator approval.']);
        $this->assertGuest();
        $this->assertSame('pending', $user->fresh()->approval_status);

        $user->update(['approval_status' => 'rejected']);
        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['login' => 'Your account request was rejected. Contact an administrator.']);
        $this->assertGuest();

        $this->actingAs($user)
            ->get(route('ors.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'Your account request was rejected. Contact an administrator.']);
        $this->assertGuest();
    }

    public function test_only_administrators_can_manage_lookup_settings(): void
    {
        $regularUser = User::factory()->create(['approval_status' => 'approved']);
        $this->actingAs($regularUser)
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $admin = User::factory()->create([
            'approval_status' => 'approved',
            'is_admin' => true,
        ]);
        $this->actingAs($admin)
            ->post(route('admin.settings.store'), [
                'category' => 'pap',
                'code' => '310200100004000',
                'label' => 'Textbooks and other Instructional Materials',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.settings.index'));
        $this->post(route('admin.settings.store'), [
            'category' => 'office',
            'code' => 'ADOPT',
            'label' => 'ADOPT A SCHOOL PROGRAM COORDINATING COUNCIL',
            'sub_value' => '02-02-3000',
            'incharge' => 'MichelleAnnDionisio',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('lookup_settings', [
            'category' => 'pap',
            'code' => '310200100004000',
            'label' => 'Textbooks and other Instructional Materials',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('lookup_settings', [
            'category' => 'office',
            'code' => 'ADOPT',
            'label' => 'ADOPT A SCHOOL PROGRAM COORDINATING COUNCIL',
            'sub_value' => '02-02-3000',
            'incharge' => 'MichelleAnnDionisio',
        ]);
        $this->assertSame([
            'office' => 'ADOPT A SCHOOL PROGRAM COORDINATING COUNCIL',
            'subValue' => '02-02-3000',
            'incharge' => 'MichelleAnnDionisio',
        ], app(OrsLookupService::class)->data()['rc']['ADOPT']);
        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Office abbreviation (RCAcr)')
            ->assertSee('Office name (RCDescription)')
            ->assertSee('RC code (RCCode2)')
            ->assertSee('Incharge')
            ->assertSee('Object code')
            ->assertSee('PAP Code');
        $this->get(route('ors.index'))
            ->assertOk()
            ->assertSee('ADOPT')
            ->assertSee('02-02-3000')
            ->assertSee('MichelleAnnDionisio')
            ->assertSee('id="rcSubCode"', false);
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
