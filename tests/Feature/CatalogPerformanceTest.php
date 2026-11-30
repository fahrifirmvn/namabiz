<?php

namespace Tests\Feature;

use App\Livewire\DiscoverSearch;
use App\Models\Certification;
use App\Models\Supplier;
use App\Observers\CatalogCacheObserver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function countQueriesForDiscover(): int
    {
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('discover.index', ['q' => 'a']))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_discover_query_count_does_not_grow_with_supplier_count(): void
    {
        Supplier::factory()->count(2)->create();
        $few = $this->countQueriesForDiscover();

        Supplier::factory()->count(10)->create();
        $many = $this->countQueriesForDiscover();

        $this->assertSame($few, $many);
    }

    public function test_filter_options_are_cached_and_invalidated_when_catalog_changes(): void
    {
        Supplier::factory()->create(['country' => 'Indonesia']);
        $this->get(route('discover.index'))->assertOk();
        $this->assertTrue(Cache::has(CatalogCacheObserver::FILTER_OPTIONS_KEY));

        Supplier::factory()->create(['country' => 'Vietnam']);
        $this->assertFalse(Cache::has(CatalogCacheObserver::FILTER_OPTIONS_KEY));

        Cache::put(CatalogCacheObserver::FILTER_OPTIONS_KEY, 'stale');
        Certification::factory()->create(['name' => 'ISO 9001', 'category' => 'Mutu']);
        $this->assertFalse(Cache::has(CatalogCacheObserver::FILTER_OPTIONS_KEY));
    }

    public function test_filter_options_work_with_database_cache_when_serializable_classes_disabled(): void
    {
        config()->set('cache.default', 'database');
        config()->set('cache.serializable_classes', false);
        Cache::forgetDriver('database');

        Supplier::factory()->create([
            'name' => 'PT Kemasan Cache Test',
            'country' => 'Indonesia',
            'industry_category' => 'Packaging Manufacturer',
        ]);
        Certification::create(['name' => 'ISO 9001:2015', 'category' => 'Quality Management']);

        // First render populates database cache
        Livewire::test(DiscoverSearch::class)
            ->call('selectCategory', 'Packaging Manufacturer')
            ->assertSee('PT Kemasan Cache Test')
            ->assertSee('Indonesia');

        // Second render reads serialized entry from database cache
        $this->get(route('discover.index', ['category' => 'Packaging Manufacturer']))
            ->assertOk()
            ->assertSee('PT Kemasan Cache Test')
            ->assertSee('ISO 9001:2015');
    }
}
