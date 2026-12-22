<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureUserHasRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function dashboards(): array
    {
        return [
            'admin' => ['admin.dashboard'],
            'provider' => ['provider.dashboard'],
            'customer' => ['customer.dashboard'],
        ];
    }

    #[DataProvider('dashboards')]
    public function test_guest_is_redirected_to_login(string $dashboard): void
    {
        $this->get(route($dashboard))->assertRedirect(route('login'));
    }

    public function test_each_role_can_open_its_own_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
        $this->actingAs(User::factory()->provider()->create())->get(route('provider.dashboard'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('customer.dashboard'))->assertOk();
    }

    public function test_customer_opening_the_admin_dashboard_is_sent_to_their_own(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_provider_opening_the_customer_dashboard_is_sent_to_their_own(): void
    {
        $this->actingAs(User::factory()->provider()->create())
            ->get(route('customer.dashboard'))
            ->assertRedirect(route('provider.dashboard'));
    }

    public function test_admin_opening_the_provider_dashboard_is_sent_to_their_own(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('provider.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
