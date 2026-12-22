<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'role' => 'customer',
            'name' => 'Sal Customer',
            'email' => 'sal@demo.com',
            'phone' => '012 555 888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    public function test_register_page_renders(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account');
    }

    public function test_register_page_preselects_provider_from_the_link(): void
    {
        $this->get(route('register', ['role' => 'provider']))
            ->assertOk()
            ->assertSee('value="provider" checked', false);
    }

    public function test_customer_registers_logs_in_and_lands_on_their_dashboard(): void
    {
        $this->post(route('register'), $this->form())
            ->assertRedirect(route('customer.dashboard'));

        $user = User::firstWhere('email', 'sal@demo.com');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isCustomer());
        $this->assertSame('012 555 888', $user->phone);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_provider_registers_unapproved_with_default_working_hours(): void
    {
        $this->post(route('register'), $this->form([
            'role' => 'provider',
            'business_name' => 'Heng Repairs',
            'location' => 'Toul Tum Pung',
        ]))->assertRedirect(route('provider.dashboard'));

        $provider = User::firstWhere('email', 'sal@demo.com');
        $this->assertTrue($provider->isProvider());
        $this->assertFalse($provider->approved);
        $this->assertSame('Heng Repairs', $provider->business_name);
        $this->assertSame(User::DEFAULT_AVAILABILITY, $provider->availability);
        $this->assertFalse($provider->isPublicProvider());
    }

    public function test_provider_must_give_a_business_name(): void
    {
        $this->post(route('register'), $this->form(['role' => 'provider']))
            ->assertSessionHasErrors('business_name');

        $this->assertGuest();
    }

    public function test_customer_business_fields_are_ignored(): void
    {
        $this->post(route('register'), $this->form(['business_name' => 'Sneaky Co']));

        $this->assertNull(User::firstWhere('email', 'sal@demo.com')->business_name);
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->post(route('register'), $this->form(['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sal@demo.com']);
    }

    public function test_extra_fields_cannot_approve_or_promote_the_account(): void
    {
        $this->post(route('register'), $this->form([
            'role' => 'provider',
            'business_name' => 'Heng Repairs',
            'approved' => '1',
            'status' => 'active',
        ]));

        $this->assertFalse(User::firstWhere('email', 'sal@demo.com')->approved);
    }

    public function test_email_already_in_use_is_rejected_ignoring_case(): void
    {
        User::factory()->create(['email' => 'sal@demo.com']);

        $this->post(route('register'), $this->form(['email' => 'SAL@demo.com']))
            ->assertSessionHasErrors(['email' => 'An account with this email already exists.']);
    }

    public function test_password_must_be_six_characters_and_confirmed(): void
    {
        $this->post(route('register'), $this->form(['password' => '12345', 'password_confirmation' => '12345']))
            ->assertSessionHasErrors('password');

        $this->post(route('register'), $this->form(['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_is_saved_in_lowercase(): void
    {
        $this->post(route('register'), $this->form(['email' => ' Sal@Demo.COM ']));

        $this->assertDatabaseHas('users', ['email' => 'sal@demo.com']);
    }
}
