<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_admin_can_create_a_category_with_generated_slug(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/admin/categories', ['nama' => 'Umbi & Palawija'])
            ->assertCreated()
            ->assertJsonPath('message', 'Kategori berhasil ditambahkan.')
            ->assertJsonPath('data.nama', 'Umbi & Palawija')
            ->assertJsonPath('data.slug', 'umbi-palawija');

        $this->assertDatabaseHas('categories', ['slug' => 'umbi-palawija']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah', 'subject_type' => Category::class]);
    }

    public function test_category_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'sayur']);

        $this->actingAs($this->admin)
            ->postJson('/api/admin/categories', ['nama' => 'Sayur', 'slug' => 'sayur'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_admin_can_update_a_category(): void
    {
        $category = Category::factory()->create(['nama' => 'Sayur', 'slug' => 'sayur']);

        $this->actingAs($this->admin)
            ->putJson('/api/admin/categories/'.$category->id, ['nama' => 'Sayuran'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Sayuran')
            ->assertJsonPath('data.slug', 'sayur');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah', 'subject_id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->deleteJson('/api/admin/categories/'.$category->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kategori');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_delete_an_unused_category(): void
    {
        $category = Category::factory()->create(['nama' => 'Buah']);

        $this->actingAs($this->admin)
            ->deleteJson('/api/admin/categories/'.$category->id)
            ->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil dihapus.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus', 'subject_id' => $category->id]);
    }

    public function test_category_list_includes_product_count(): void
    {
        $category = Category::factory()->create(['nama' => 'Sayur', 'slug' => 'sayur']);
        Product::factory()->count(2)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->getJson('/api/admin/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'sayur')
            ->assertJsonPath('data.0.jumlah_produk', 2);
    }
}
