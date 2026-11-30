<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConsolidatedCatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_preserves_tags_and_most_recent_comparison(): void
    {
        $supplier = Supplier::factory()->create();
        $otherSupplier = Supplier::factory()->create();
        $user = User::factory()->create();
        $migration = require database_path('migrations/2026_11_30_101852_consolidate_supplier_tags_and_latest_comparisons.php');
        $migration->down();

        $tags = ['Laminasi "Food Grade"', 'Kemasan & Cetak'];
        DB::table('supplier_tags')->insert([
            ['supplier_id' => $supplier->id, 'tag_name' => $tags[0]],
            ['supplier_id' => $supplier->id, 'tag_name' => $tags[1]],
        ]);
        $latestIds = [$supplier->id, $otherSupplier->id];
        DB::table('comparisons')->insert([
            ['user_id' => $user->id, 'supplier_ids' => json_encode($latestIds), 'created_at' => '2026-11-29 10:00:00'],
            ['user_id' => $user->id, 'supplier_ids' => json_encode([$supplier->id]), 'created_at' => '2026-11-28 10:00:00'],
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasTable('supplier_tags'));
        $this->assertFalse(Schema::hasTable('comparisons'));
        $this->assertSame($tags, $supplier->fresh()->tags);
        $this->assertSame([], $otherSupplier->fresh()->tags);
        $this->assertSame($latestIds, $user->fresh()->latest_comparison_supplier_ids);
    }

    public function test_catalog_search_matches_part_of_a_tag(): void
    {
        Supplier::factory()->create(['name' => 'PT Kemasan Citra', 'tags' => ['Cetak Rotogravure']]);
        Supplier::factory()->create(['name' => 'PT Kemasan Timur', 'tags' => ['Cetak Offset']]);

        $this->get(route('discover.index', ['q' => 'tograv']))
            ->assertSee('PT Kemasan Citra')
            ->assertDontSee('PT Kemasan Timur');
    }

    public function test_dropping_category_table_leaves_supplier_categories_available(): void
    {
        $supplier = Supplier::factory()->create(['industry_category' => 'Kemasan Kaca']);
        $migration = require database_path('migrations/2026_11_30_102721_drop_industry_categories_table.php');
        $migration->down();

        $this->assertDatabaseHas('industry_categories', ['name' => 'Kemasan Kaca', 'slug' => 'kemasan-kaca']);

        $migration->up();

        $this->assertFalse(Schema::hasTable('industry_categories'));
        $this->assertSame('Kemasan Kaca', $supplier->fresh()->industry_category);
        $this->getJson(route('api.filters'))->assertJsonPath('data.categories.0.name', 'Kemasan Kaca');
    }

    public function test_standalone_category_admin_page_is_removed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/categories')->assertNotFound();
    }
}
