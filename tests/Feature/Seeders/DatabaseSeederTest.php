<?php

namespace Tests\Feature\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_creates_the_eight_categories_and_the_admin(): void
    {
        $this->seed();

        $this->assertEquals(
            ['Home Cleaning', 'Plumbing', 'Electrical', 'Tutoring', 'Beauty & Spa', 'Moving', 'Gardening', 'Photography'],
            Category::orderBy('id')->pluck('name')->all(),
        );
        $this->assertSame('🧹', Category::firstWhere('name', 'Home Cleaning')->icon);

        $admin = User::firstWhere('email', 'admin@handyhub.com');
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('admin123', $admin->password));
    }

    public function test_seeding_twice_does_not_create_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(8, Category::count());
        $this->assertSame(1, User::count());
    }

    public function test_default_seeding_adds_no_demo_data(): void
    {
        $this->seed();

        $this->assertSame(0, Service::count());
        $this->assertSame(0, Booking::count());
    }

    public function test_demo_seeder_adds_the_readme_accounts_with_services_and_bookings(): void
    {
        $this->seed();
        $this->seed(DemoSeeder::class);

        $customer = User::firstWhere('email', 'hekki@demo.com');
        $provider = User::firstWhere('email', 'provider@demo.com');

        $this->assertTrue($customer->isCustomer());
        $this->assertTrue(Hash::check('123hekki', $customer->password));
        $this->assertTrue($provider->isPublicProvider());
        $this->assertTrue(Hash::check('123pro', $provider->password));
        $this->assertSame(12, Service::bookable()->count());
        $this->assertSame(8, Category::count());
        $this->assertSame(3, $customer->customerBookings()->count());
    }

    public function test_demo_seeder_can_run_twice_without_failing(): void
    {
        $this->seed();
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::where('email', 'hekki@demo.com')->count());
        $this->assertSame(1, User::where('email', 'provider@demo.com')->count());
    }
}
