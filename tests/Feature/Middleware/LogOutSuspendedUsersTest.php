<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogOutSuspendedUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_suspended_while_logged_in_is_logged_out_on_their_next_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('customer.dashboard'))->assertOk();

        $user->update(['status' => User::STATUS_SUSPENDED]);

        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'This account has been suspended. Please contact support.']);

        $this->assertGuest();
    }

    public function test_active_user_stays_logged_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
