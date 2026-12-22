<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_new_requests_appear_on_every_admin_page(): void
    {
        User::factory()->unapproved()->create(['business_name' => 'Waiting Co']);
        User::factory()->declined()->create(['business_name' => 'Declined Co']);

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertSee('1 new provider request')
            ->assertSee('Waiting Co')
            ->assertDontSee('Declined Co');
    }

    public function test_admin_approves_declines_and_revokes(): void
    {
        $provider = User::factory()->unapproved()->create();

        $this->actingAs($this->admin);
        $this->patch(route('admin.providers.approval', $provider), ['action' => 'decline'])->assertSessionHas('status', 'Provider request declined.');
        $provider->refresh();
        $this->assertFalse($provider->approved);
        $this->assertTrue($provider->declined);

        $this->patch(route('admin.providers.approval', $provider), ['action' => 'approve'])->assertSessionHas('status', 'Provider approved and now visible in search.');
        $provider->refresh();
        $this->assertTrue($provider->isPublicProvider());
        $this->assertFalse($provider->declined);

        $this->patch(route('admin.providers.approval', $provider), ['action' => 'revoke'])->assertSessionHasNoErrors();
        $this->assertFalse($provider->refresh()->isPublicProvider());
    }

    public function test_declined_provider_sees_the_declined_notice(): void
    {
        $this->actingAs(User::factory()->declined()->create())
            ->get(route('provider.dashboard'))
            ->assertSee('Request declined.')
            ->assertDontSee('Awaiting approval.');
    }

    public function test_approval_only_works_on_providers(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.providers.approval', $customer), ['action' => 'approve'])->assertNotFound();
        $this->actingAs($this->admin)->patch(route('admin.providers.approval', User::factory()->unapproved()->create()), ['action' => 'promote'])->assertSessionHasErrors('action');
    }

    public function test_provider_list_filters_by_state(): void
    {
        User::factory()->unapproved()->create(['business_name' => 'Waiting Co']);
        User::factory()->provider()->create(['business_name' => 'Approved Co']);
        User::factory()->provider()->suspended()->create(['business_name' => 'Suspended Co']);

        $this->actingAs($this->admin);
        $this->get(route('admin.providers.index', ['filter' => 'approved']))->assertSee('Approved Co')->assertDontSee('Suspended Co');
        $this->get(route('admin.providers.index', ['filter' => 'suspended']))->assertSee('Suspended Co')->assertDontSee('Approved Co');
    }

    public function test_services_list_searches_and_admin_hides_or_deletes_any_service(): void
    {
        $service = Service::factory()->for(User::factory()->provider()->state(['business_name' => 'Heng Repairs']), 'provider')->create(['title' => 'Fix tap']);
        Service::factory()->create(['title' => 'Paint wall']);
        $past = Booking::factory()->completed()->for($service)->create();

        $this->actingAs($this->admin);
        $this->get(route('admin.providers.index', ['q' => 'heng']))->assertSee('Fix tap')->assertDontSee('Paint wall');

        $this->patch(route('admin.services.toggle', $service))->assertSessionHas('status', 'Service hidden from customers.');
        $this->assertFalse($service->refresh()->active);

        $this->delete(route('admin.services.destroy', $service))->assertSessionHas('status', 'Service deleted.');
        $this->assertModelMissing($service);
        $this->assertNull($past->refresh()->service_id);
    }
}
