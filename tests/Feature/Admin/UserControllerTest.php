<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Site Admin']);
    }

    public function test_list_filters_by_search_role_and_status(): void
    {
        User::factory()->create(['name' => 'Sal Customer', 'email' => 'sal@demo.com']);
        User::factory()->provider()->suspended()->create(['name' => 'Dara Heng', 'business_name' => 'Heng Repairs']);

        $this->actingAs($this->admin);
        $this->get(route('admin.users.index'))->assertSee('Sal Customer')->assertSee('Dara Heng')->assertSee('(you)');
        $this->get(route('admin.users.index', ['q' => 'repairs']))->assertSee('Dara Heng')->assertDontSee('Sal Customer');
        $this->get(route('admin.users.index', ['role' => 'customer']))->assertSee('Sal Customer')->assertDontSee('Dara Heng');
        $this->get(route('admin.users.index', ['status' => 'suspended']))->assertSee('Dara Heng')->assertDontSee('Sal Customer');
    }

    public function test_admin_creates_a_provider_who_starts_approved(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Pro', 'email' => ' NEW@Demo.com ', 'role' => 'provider', 'business_name' => '', 'phone' => '012 000 111', 'password' => 'secret1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User created.');

        $user = User::query()->where('email', 'new@demo.com')->sole();
        $this->assertTrue($user->isProvider());
        $this->assertTrue($user->approved);
        $this->assertSame('New Pro', $user->business_name);
        $this->assertSame(User::DEFAULT_AVAILABILITY, $user->availability);
        $this->assertTrue(Hash::check('secret1', $user->password));
    }

    public function test_new_user_needs_a_unique_email_and_a_password(): void
    {
        User::factory()->create(['email' => 'taken@demo.com']);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'taken@demo.com', 'role' => 'boss', 'password' => '123'])
            ->assertSessionHasErrors([
                'name' => 'Name is required.',
                'email' => 'Email is already in use.',
                'role' => 'Please choose a role.',
                'password' => 'Password must be at least 6 characters.',
            ]);
    }

    public function test_admin_edits_a_user_without_changing_role_or_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $user), ['name' => 'Renamed', 'email' => 'renamed@demo.com', 'role' => 'admin', 'phone' => '099', 'password' => ''])
            ->assertSessionHas('status', 'User updated.');

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame('renamed@demo.com', $user->email);
        $this->assertTrue($user->isCustomer());
        $this->assertTrue(Hash::check('old-secret', $user->password));

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), ['name' => 'Renamed', 'email' => 'renamed@demo.com', 'password' => 'brand-new']);
        $this->assertTrue(Hash::check('brand-new', $user->refresh()->password));
    }

    public function test_admin_suspends_and_reactivates_but_not_themselves(): void
    {
        $user = User::factory()->create(['name' => 'Sal']);

        $this->actingAs($this->admin)->patch(route('admin.users.status', $user))->assertSessionHas('status', 'Sal is now suspended.');
        $this->assertTrue($user->refresh()->isSuspended());
        $this->actingAs($this->admin)->patch(route('admin.users.status', $user))->assertSessionHas('status', 'Sal is now active.');
        $this->assertFalse($user->refresh()->isSuspended());

        $this->actingAs($this->admin)->patch(route('admin.users.status', $this->admin))->assertSessionHasErrors('action');
        $this->assertFalse($this->admin->refresh()->isSuspended());
    }

    public function test_deleting_a_provider_removes_their_services_bookings_and_photos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/a.png', 'x');
        Storage::disk('public')->put('gallery/g.png', 'x');
        Storage::disk('public')->put('services/s.png', 'x');
        $provider = User::factory()->provider()->create(['avatar' => 'avatars/a.png', 'gallery' => ['gallery/g.png']]);
        $service = Service::factory()->for($provider, 'provider')->create(['image' => 'services/s.png']);
        $booking = Booking::factory()->for($service)->create();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $provider))->assertSessionHas('status', 'User deleted.');

        $this->assertModelMissing($provider);
        $this->assertModelMissing($service);
        $this->assertModelMissing($booking);
        Storage::disk('public')->assertMissing(['avatars/a.png', 'gallery/g.png', 'services/s.png']);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('action');

        $this->assertModelExists($this->admin);
    }
}
