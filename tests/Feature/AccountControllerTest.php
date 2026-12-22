<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_page_shows_the_customers_details(): void
    {
        $customer = User::factory()->create(['name' => 'Hekki Sok', 'phone' => '012 345 678']);

        $this->actingAs($customer)
            ->get(route('customer.account'))
            ->assertOk()
            ->assertSee('Hekki Sok')
            ->assertSee('012 345 678')
            ->assertSee($customer->email);
    }

    public function test_user_can_update_name_and_phone_but_not_email(): void
    {
        $customer = User::factory()->create(['email' => 'hekki@demo.com']);

        $this->actingAs($customer)
            ->from(route('customer.account'))
            ->put(route('account.profile'), ['name' => 'Hekki New', 'phone' => '099 000 111', 'email' => 'other@demo.com'])
            ->assertRedirect(route('customer.account'))
            ->assertSessionHas('status', 'Profile saved.');

        $customer->refresh();
        $this->assertSame('Hekki New', $customer->name);
        $this->assertSame('099 000 111', $customer->phone);
        $this->assertSame('hekki@demo.com', $customer->email);
    }

    public function test_name_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('account.profile'), ['name' => 'A'])
            ->assertSessionHasErrorsIn('profile', ['name' => 'Please enter your name.']);
    }

    public function test_user_can_change_password_with_the_current_one(): void
    {
        $customer = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($customer)
            ->put(route('account.password'), ['current_password' => 'old-secret', 'password' => 'new-secret'])
            ->assertSessionHas('status', 'Password updated.');

        $this->assertTrue(Hash::check('new-secret', $customer->refresh()->password));
    }

    public function test_wrong_current_password_or_short_new_password_is_refused(): void
    {
        $customer = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($customer)
            ->put(route('account.password'), ['current_password' => 'wrong', 'password' => 'new-secret'])
            ->assertSessionHasErrorsIn('password', ['current_password' => 'Current password is incorrect.']);
        $this->actingAs($customer)
            ->put(route('account.password'), ['current_password' => 'old-secret', 'password' => '123'])
            ->assertSessionHasErrorsIn('password', ['password' => 'New password must be at least 6 characters.']);

        $this->assertTrue(Hash::check('old-secret', $customer->refresh()->password));
    }

    public function test_guests_cannot_change_an_account(): void
    {
        $this->put(route('account.profile'), ['name' => 'Someone'])->assertRedirect(route('login'));
    }
}
