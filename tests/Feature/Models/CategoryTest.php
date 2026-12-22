<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_lists_its_services(): void
    {
        $service = Service::factory()->create();

        $this->assertTrue($service->category->services->contains($service));
    }

    public function test_a_category_with_services_cannot_be_deleted(): void
    {
        $service = Service::factory()->create();

        $this->expectException(QueryException::class);

        $service->category->delete();
    }

    public function test_an_unused_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $category->delete();

        $this->assertModelMissing($category);
    }
}
