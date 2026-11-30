<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table): void {
            $table->json('tags')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->json('latest_comparison_supplier_ids')->nullable();
        });

        DB::table('suppliers')->select('id')->chunkById(250, function (Collection $suppliers): void {
            $tags = DB::table('supplier_tags')
                ->whereIn('supplier_id', $suppliers->pluck('id'))
                ->orderBy('id')
                ->get()
                ->groupBy('supplier_id');

            foreach ($suppliers as $supplier) {
                $names = $tags->get($supplier->id)?->pluck('tag_name')->all() ?? [];
                DB::table('suppliers')->where('id', $supplier->id)
                    ->update(['tags' => json_encode($names, JSON_THROW_ON_ERROR)]);
            }
        });

        DB::table('users')
            ->select('id')
            ->addSelect([
                'supplier_ids' => DB::table('comparisons')
                    ->select('supplier_ids')
                    ->whereColumn('comparisons.user_id', 'users.id')
                    ->orderByRaw('case when created_at is null then 1 else 0 end')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->chunkById(250, function (Collection $users): void {
                foreach ($users as $user) {
                    if ($user->supplier_ids !== null) {
                        DB::table('users')->where('id', $user->id)
                            ->update(['latest_comparison_supplier_ids' => $user->supplier_ids]);
                    }
                }
            });

        Schema::drop('supplier_tags');
        Schema::drop('comparisons');
    }

    /**
     * Restore tags and each user's latest comparison; older history requires a backup.
     */
    public function down(): void
    {
        Schema::create('supplier_tags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('tag_name');
            $table->index('supplier_id');
        });

        Schema::create('comparisons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('supplier_ids');
            $table->timestamps();
        });

        DB::table('suppliers')->select(['id', 'tags'])->whereNotNull('tags')->chunkById(250, function (Collection $suppliers): void {
            foreach ($suppliers as $supplier) {
                $names = json_decode($supplier->tags, true, flags: JSON_THROW_ON_ERROR);
                foreach ($names as $name) {
                    DB::table('supplier_tags')->insert(['supplier_id' => $supplier->id, 'tag_name' => $name]);
                }
            }
        });

        DB::table('users')->select(['id', 'latest_comparison_supplier_ids'])->whereNotNull('latest_comparison_supplier_ids')
            ->chunkById(250, function (Collection $users): void {
                foreach ($users as $user) {
                    DB::table('comparisons')->insert([
                        'user_id' => $user->id,
                        'supplier_ids' => $user->latest_comparison_supplier_ids,
                    ]);
                }
            });

        Schema::table('suppliers', function (Blueprint $table): void {
            $table->dropColumn('tags');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('latest_comparison_supplier_ids');
        });
    }
};
