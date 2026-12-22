<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_adds_a_category_with_a_default_icon(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'Gardening', 'icon' => '', 'description' => 'Lawns and hedges.'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status', 'Category saved.');

        $category = Category::query()->where('name', 'Gardening')->sole();
        $this->assertSame('🛠️', $category->icon);
        $this->assertSame('Lawns and hedges.', $category->description);
    }

    public function test_names_are_required_and_unique(): void
    {
        $existing = Category::factory()->create(['name' => 'Plumbing']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => ''])->assertSessionHasErrors(['name' => 'Name is required.']);
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Plumbing'])->assertSessionHasErrors(['name' => 'A category with this name exists.']);
        $this->actingAs($this->admin)->put(route('admin.categories.update', $existing), ['name' => 'Plumbing', 'icon' => '🔧'])->assertSessionHasNoErrors();

        $this->assertSame('🔧', $existing->refresh()->icon);
    }

    public function test_list_shows_service_counts(): void
    {
        $category = Category::factory()->create(['name' => 'Painting']);
        Service::factory()->count(2)->for($category)->create();

        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertSeeInOrder(['Painting', '2']);
    }

    public function test_only_unused_categories_can_be_deleted(): void
    {
        $used = Category::factory()->create();
        Service::factory()->for($used)->create();
        $unused = Category::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $used))
            ->assertSessionHasErrors(['action' => "Can't delete: 1 service use this category. Move them first."]);
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $unused))->assertSessionHas('status', 'Category deleted.');

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }
}
