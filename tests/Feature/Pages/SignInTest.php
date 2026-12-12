<?php

namespace Tests\Feature\Pages;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

/**
 * Signing in to read the audit trail, and the audit viewer (/audit) that only signed-in users open.
 */
class SignInTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_signs_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com']);

        $this->post(route('login.store'), ['email' => 'reader@example.com', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_wrong_credentials_are_refused_and_throttled(): void
    {
        User::factory()->create(['email' => 'reader@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['email' => 'reader@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }
        $this->post(route('login.store'), ['email' => 'reader@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signing_in_clears_the_failed_attempts(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com']);
        $attempt = fn (string $password) => $this->post(route('login.store'), ['email' => 'reader@example.com', 'password' => $password]);

        foreach (range(1, 4) as $failure) {
            $attempt('wrong');
        }
        $attempt('password');
        $this->post(route('logout'));
        $attempt('wrong');
        $attempt('password')->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_signed_in_user_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect();
    }

    public function test_the_audit_viewer_sends_a_guest_to_the_login_page(): void
    {
        $this->get(route('auditor.index'))->assertRedirect(route('login'));
    }

    public function test_a_signed_in_user_opens_the_audit_viewer(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('auditor.index'))
            ->assertOk()
            ->assertSee('What is audited');
    }

    public function test_reading_the_audit_viewer_is_logged_to_the_auditor_channel(): void
    {
        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('info')->once()->with('Audit viewer request: auditor.index', Mockery::on(
            fn (array $context): bool => 'reader@example.com' === ($context['user'] ?? null) && 200 === ($context['status'] ?? null),
        ));
        Log::shouldReceive('channel')->once()->with('auditor')->andReturn($logger);

        $this->actingAs(User::factory()->create(['email' => 'reader@example.com']))
            ->get(route('auditor.index'))
            ->assertOk();
    }
}
