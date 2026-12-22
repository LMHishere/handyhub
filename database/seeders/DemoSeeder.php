<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Fake providers, services and bookings for trying the site. Not run by default:
     * php artisan db:seed --class=DemoSeeder (after the normal seeders, so the categories exist).
     */
    public function run(): void
    {
        if (User::where('email', 'hekki@demo.com')->exists()) {
            $this->command?->info('Demo data is already there; nothing added.');

            return;
        }

        $categories = Category::all();

        $customer = User::factory()->create([
            'name' => 'Hekki',
            'email' => 'hekki@demo.com',
            'password' => '123hekki',
        ]);

        $demoProvider = User::factory()->provider()->create([
            'name' => 'Demo Provider',
            'email' => 'provider@demo.com',
            'password' => '123pro',
            'business_name' => 'Demo Home Services',
            'location' => 'Toul Tum Pung, Phnom Penh',
        ]);

        User::factory(5)->provider()->create()
            ->push($demoProvider)
            ->each(fn (User $provider) => Service::factory(2)
                ->for($provider, 'provider')
                ->recycle($categories)
                ->create());

        Booking::factory(3)
            ->for($customer, 'customer')
            ->recycle(Service::all())
            ->create();
    }
}
