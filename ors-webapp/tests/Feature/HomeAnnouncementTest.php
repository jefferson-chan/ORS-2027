<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class HomeAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_the_public_box_b_announcement(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('[BUDGET CHIEF NAME]')
            ->assertSee('Chief Administrative Officer')
            ->assertSee('Not set');

        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)->get(route('home'))->assertSee(route('admin.settings.index'));
        $this->get(route('admin.settings.index'))->assertSee('Home announcement: Box B signatory');
        $this->put(route('admin.announcement.update'), [
            'announcement' => "New instructions\nfor Box B",
            'budget_chief' => 'Jane <Chief> Doe',
            'designation' => 'Budget Officer',
            'effectivity_date' => '2027-01-15',
        ])->assertRedirect(route('admin.settings.index'))->assertSessionHas('success');

        Auth::logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('New instructions')
            ->assertSee('for Box B')
            ->assertSee('Jane &lt;Chief&gt; Doe', false)
            ->assertDontSee('Jane <Chief> Doe', false)
            ->assertSee('Budget Officer')
            ->assertSee('January 15, 2027');

        $this->actingAs($admin)->put(route('admin.announcement.update'), [
            'announcement' => 'Revised instructions',
            'budget_chief' => 'Another Chief',
            'designation' => 'Director',
            'effectivity_date' => '',
        ])->assertRedirect(route('admin.settings.index'));
        $this->assertDatabaseCount('home_announcements', 1);
        $this->get(route('home'))->assertSee('Another Chief')->assertSee('Not set')->assertDontSee('January 15, 2027');
    }

    public function test_only_approved_admins_can_update_the_announcement_and_invalid_data_is_rejected(): void
    {
        $data = [
            'announcement' => 'Changed announcement',
            'budget_chief' => 'Chief',
            'designation' => 'Director',
            'effectivity_date' => '2027-01-15',
        ];
        $this->put(route('admin.announcement.update'), $data)->assertRedirect(route('login'));
        $user = User::factory()->create(['approval_status' => 'approved', 'is_admin' => false]);
        $this->actingAs($user)->put(route('admin.announcement.update'), $data)->assertForbidden();
        $pendingAdmin = User::factory()->create(['approval_status' => 'pending', 'is_admin' => true]);
        $this->actingAs($pendingAdmin)->put(route('admin.announcement.update'), $data)->assertRedirect(route('login'));

        $admin = User::factory()->create(['approval_status' => 'approved', 'is_admin' => true]);
        $this->actingAs($admin)->put(route('admin.announcement.update'), [
            'announcement' => '',
            'budget_chief' => '',
            'designation' => '',
            'effectivity_date' => '2027-02-30',
        ])->assertSessionHasErrors(['announcement', 'budget_chief', 'designation', 'effectivity_date']);
        $this->assertDatabaseHas('home_announcements', ['id' => 1, 'budget_chief' => '[BUDGET CHIEF NAME]']);
    }
}
