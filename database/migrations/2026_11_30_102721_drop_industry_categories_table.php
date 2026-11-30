<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::drop('industry_categories');
    }

    /**
     * Rebuild category names from supplier profiles. Old descriptions and slugs require a backup.
     */
    public function down(): void
    {
        Schema::create('industry_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        $names = DB::table('suppliers')->whereNotNull('industry_category')
            ->where('industry_category', '!=', '')
            ->distinct()
            ->orderBy('industry_category')
            ->pluck('industry_category');

        $usedSlugs = [];
        foreach ($names as $name) {
            $baseSlug = Str::slug($name) ?: 'category';
            $slug = $baseSlug;
            for ($suffix = 1; isset($usedSlugs[$slug]); $suffix++) {
                $slug = "{$baseSlug}-{$suffix}";
            }

            DB::table('industry_categories')->insert(['name' => $name, 'slug' => $slug]);
            $usedSlugs[$slug] = true;
        }
    }
};
