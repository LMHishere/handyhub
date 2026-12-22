<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rolesAndDashboards(): array
    {
        return [
            'admin' => ['admin', 'admin.dashboard'],
            'provider' => ['provider', 'provider.dashboard'],
            'customer' => ['customer', 'customer.dashboard'],
        ];
    }

    #[DataProvider('rolesAndDashboards')]
    public function test_valid_login_redirects_to_the_users_dashboard(string $role, string $dashboard): void
    {
        $user = User::factory()->{$role}()->create(['password' => 'secret123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route($dashboard));

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_matched_ignoring_case_and_spaces(): void
    {
        $user = User::factory()->create(['email' => 'sal@demo.com', 'password' => 'secret123']);

        $this->post(route('login'), ['email' => '  SAL@Demo.com ', 'password' => 'secret123']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_with_a_message(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Invalid email or password.']);

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create(['password' => 'secret123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors(['email' => 'This account has been suspended. Please contact support.']);

        $this->assertGuest();
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_returns_to_the_page_the_guest_first_asked_for(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret123']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_logged_in_user_visiting_login_is_sent_to_their_dashboard(): void
    {
        $this->actingAs(User::factory()->provider()->create())
            ->get(route('login'))
            ->assertRedirect(route('provider.dashboard'));
    }

    public function test_logout_ends_the_session_and_returns_home(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/logout')
            ->assertMethodNotAllowed();

        $this->assertAuthenticated();
    }
}
