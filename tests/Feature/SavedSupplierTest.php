<?php

namespace Tests\Feature;

use App\Models\SavedSupplier;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedSupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_saved_suppliers_page(): void
    {
        $response = $this->get(route('saved.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_saved_suppliers_page(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create(['name' => 'PT Pasokan Unggul']);

        SavedSupplier::create([
            'user_id' => $user->id,
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($user)->get(route('saved.index', ['collection' => '999']));

        $response->assertOk()
            ->assertSee('Pemasok Tersimpan')
            ->assertSee('PT Pasokan Unggul')
            ->assertDontSee('Proyek Pengadaan');
    }

    public function test_user_can_search_saved_suppliers_without_seeing_other_users_bookmarks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $packagingSupplier = Supplier::factory()->create(['name' => 'PT Kemasan Kita']);
        $metalSupplier = Supplier::factory()->create(['name' => 'PT Logam Kita', 'industry_category' => 'Logam']);
        $otherPackagingSupplier = Supplier::factory()->create(['name' => 'PT Kemasan Orang Lain']);
        $user->savedSuppliers()->create(['supplier_id' => $packagingSupplier->id]);
        $user->savedSuppliers()->create(['supplier_id' => $metalSupplier->id]);
        $otherUser->savedSuppliers()->create(['supplier_id' => $otherPackagingSupplier->id]);

        $this->actingAs($user)->get(route('saved.index', ['q' => 'Kemasan']))
            ->assertSee('PT Kemasan Kita')
            ->assertDontSee('PT Logam Kita')
            ->assertDontSee('PT Kemasan Orang Lain');
    }

    public function test_user_can_remove_supplier_from_saved(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create();
        $saved = SavedSupplier::create([
            'user_id' => $user->id,
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($user)->delete(route('saved.destroy', $saved));

        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('saved_suppliers', [
            'id' => $saved->id,
        ]);
    }
}
