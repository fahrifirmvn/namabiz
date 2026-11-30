<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemovedSupplierFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_removes_projects_and_reviews_but_keeps_bookmarks(): void
    {
        $migration = require database_path('migrations/2026_11_30_100925_remove_supplier_reviews_and_procurement_collections.php');
        $migration->down();

        $user = User::factory()->create();
        $supplier = Supplier::factory()->create(['name' => 'PT Favorit Lama']);
        $projectId = DB::table('procurement_collections')->insertGetId([
            'user_id' => $user->id,
            'name' => 'Proyek Lama',
        ]);
        $bookmark = $user->savedSuppliers()->create(['supplier_id' => $supplier->id]);
        DB::table('saved_suppliers')->where('id', $bookmark->id)->update(['collection_id' => $projectId]);
        DB::table('supplier_reviews')->insert([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'rating' => 4,
            'title' => 'Ulasan Lama',
            'comment' => 'Komentar lama.',
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasTable('procurement_collections'));
        $this->assertFalse(Schema::hasTable('supplier_reviews'));
        $this->assertFalse(Schema::hasColumn('saved_suppliers', 'collection_id'));
        $this->assertDatabaseHas('saved_suppliers', [
            'id' => $bookmark->id,
            'user_id' => $user->id,
            'supplier_id' => $supplier->id,
        ]);
    }

    public function test_old_review_tab_opens_supplier_summary_without_reviews(): void
    {
        $supplier = Supplier::factory()->create();

        $this->get(route('suppliers.show', ['supplier' => $supplier->slug, 'tab' => 'ulasan']))
            ->assertSee("activeTab: 'ringkasan'", false)
            ->assertDontSee('Ulasan');
    }

    public function test_old_admin_review_tab_opens_supplier_profile_editor(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($admin)->get(route('admin.suppliers.edit', ['supplier' => $supplier, 'tab' => 'ulasan']))
            ->assertSee("tab: 'profil'", false)
            ->assertDontSee('Moderasi Ulasan');
    }

    public function test_dashboard_no_longer_shows_procurement_projects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('Pemasok tersimpan')
            ->assertDontSee('Proyek pengadaan');
    }

    public function test_removed_feature_endpoints_return_not_found(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create();
        $bookmark = $user->savedSuppliers()->create(['supplier_id' => $supplier->id]);

        $this->actingAs($user)->post("/suppliers/{$supplier->slug}/reviews")->assertNotFound();
        $this->post('/procurement-collections')->assertNotFound();
        $this->post("/saved-suppliers/{$bookmark->id}/move")->assertNotFound();
    }
}
