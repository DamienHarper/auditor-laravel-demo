<?php

namespace Tests\Feature\Pages;

use App\Auth\Impersonation;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Act as" of the navigation bar: administrators only, and only back to who started it.
 */
class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_sees_the_act_as_buttons(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->assertPageReads($this->get(route('home')), 'Act as Editor', 'Act as Viewer');
    }

    public function test_an_editor_neither_sees_them_nor_acts_as_another_user(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $viewer = User::factory()->create(['email' => 'viewer@blog.com']);
        $this->actingAs($editor);

        $this->get(route('home'))->assertDontSee('Act as');
        $this->post(route('impersonation.start', $viewer->email))->assertForbidden();
        $this->assertAuthenticatedAs($editor);
    }

    public function test_an_administrator_does_not_act_as_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('impersonation.start', $admin->email))->assertForbidden();
        $this->assertFalse(session()->has(Impersonation::SESSION_KEY));
    }

    public function test_an_administrator_acting_as_another_one_does_not_act_as_a_third_user(): void
    {
        $first = User::factory()->admin()->create();
        $second = User::factory()->admin()->create(['email' => 'second@blog.com']);
        User::factory()->create(['email' => 'viewer@blog.com']);
        $this->actingAs($first)->post(route('impersonation.start', $second->email))->assertRedirect(route('home'));

        $this->get(route('home'))->assertDontSee('Act as');
        $this->post(route('impersonation.start', 'viewer@blog.com'))->assertForbidden();

        // "Stop" goes back to the first one
        $this->post(route('impersonation.stop'));
        $this->assertAuthenticatedAs($first);
    }

    public function test_stop_without_acting_as_anyone_is_refused(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->post(route('impersonation.stop'))->assertForbidden();
        $this->assertAuthenticatedAs($editor);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->post(route('impersonation.start', 'viewer@blog.com'))->assertRedirect(route('login'));
    }
}
