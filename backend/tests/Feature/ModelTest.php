<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_reference_is_generated_in_expected_format(): void
    {
        $firstLead = Lead::factory()->create();
        $secondLead = Lead::factory()->create();

        $this->assertSame('LD-000001', $firstLead->kode_ref);
        $this->assertSame('LD-000002', $secondLead->kode_ref);
    }

    public function test_product_relationships_are_configured(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
        ]);

        $this->assertTrue($product->category->is($category));
        $this->assertCount(0, $product->images);
        $this->assertCount(0, $product->leads);
    }

    public function test_product_uses_soft_deletes(): void
    {
        $product = Product::factory()->create();

        $product->delete();

        $this->assertSoftDeleted($product);
        $this->assertNull(Product::query()->find($product->id));
        $this->assertNotNull(Product::withTrashed()->find($product->id));
    }
}
