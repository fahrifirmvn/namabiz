<?php

namespace App\Models;

use App\Observers\CatalogCacheObserver;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(CatalogCacheObserver::class)]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'logo', 'cover_image', 'tagline', 'description', 'country', 'city',
        'industry_category', 'is_verified', 'about', 'website', 'whatsapp', 'email',
        'founded_year', 'company_size', 'production_capacity', 'moq',
        'avg_lead_time', 'carbon_footprint_report', 'tags',
    ];

    protected $attributes = [
        'tags' => '[]',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'founded_year' => 'integer',
        'tags' => 'array',
    ];

    /**
     * Load only the aggregates needed by supplier cards instead of whole relations.
     */
    public function scopeWithCardStats(Builder $query): Builder
    {
        return $query->withCount('documents');
    }

    public function scopeWhereTagMatches(Builder $query, string $pattern): Builder
    {
        $tagRows = match ($query->getConnection()->getDriverName()) {
            'mysql', 'mariadb' => "json_table(coalesce(suppliers.tags, json_array()), '$[*]' columns (value varchar(255) path '$')) as tag",
            'pgsql' => 'json_array_elements_text(suppliers.tags) as tag(value)',
            'sqlsrv' => 'openjson(suppliers.tags) as tag',
            default => 'json_each(suppliers.tags) as tag',
        };

        return $query->whereRaw("exists (select 1 from {$tagRows} where tag.value like ?)", [$pattern]);
    }

    /**
     * Eagerly attach the authenticated user's saved state without N+1 EXISTS queries.
     */
    public function scopeWithUserSavedStatus(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query;
        }

        return $query->withExists([
            'savedBy as is_saved' => fn (Builder $savedQuery) => $savedQuery->where('user_id', $user->id),
        ]);
    }

    /**
     * Score how complete the public profile is.
     *
     * @return array{percent: int, missing: array<int, string>}
     */
    public function profileCompleteness(): array
    {
        $count = function (string $relation): int {
            if (array_key_exists($relation.'_count', $this->attributes)) {
                return (int) $this->attributes[$relation.'_count'];
            }

            if ($this->relationLoaded($relation)) {
                return $this->getRelation($relation)->count();
            }

            return $this->{$relation}()->count();
        };

        $checks = [
            'Logo' => filled($this->logo),
            'Tagline' => filled($this->tagline),
            'Deskripsi / Tentang' => filled($this->about) || filled($this->description),
            'Kontak WhatsApp atau Email' => filled($this->whatsapp) || filled($this->email),
            'Website' => filled($this->website),
            'Kota' => filled($this->city),
            'MOQ' => filled($this->moq),
            'Kapasitas produksi' => filled($this->production_capacity),
            'Lead time' => filled($this->avg_lead_time),
            'Ukuran perusahaan' => filled($this->company_size),
            'Tahun berdiri' => filled($this->founded_year),
            'Kemampuan inti (tag)' => ! empty($this->tags),
            'Sertifikasi' => $count('certifications') > 0,
            'Dokumen' => $count('documents') > 0,
        ];

        $missing = array_keys(array_filter($checks, fn (bool $done): bool => ! $done));

        return [
            'percent' => (int) round((count($checks) - count($missing)) / count($checks) * 100),
            'missing' => $missing,
        ];
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (empty($this->whatsapp)) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', (string) $this->whatsapp) ?? '';
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        if ($phone === '' || strlen($phone) < 7 || strlen($phone) > 15) {
            return null;
        }

        $cleanName = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $this->name));
        $text = rawurlencode("Halo {$cleanName}, saya menemukan profil perusahaan Anda di platform Namabiz.");

        return "https://wa.me/{$phone}?text={$text}";
    }

    public function getSafeWebsiteUrlAttribute(): ?string
    {
        $raw = trim((string) $this->website);
        if ($raw === '') {
            return null;
        }

        $raw = preg_replace('/[\x00-\x1F\x7F\s]+/', '', $raw) ?? '';
        $candidate = str_contains($raw, ':') ? $raw : 'https://'.$raw;
        $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true) || ! filter_var($candidate, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $candidate;
    }

    public function certifications()
    {
        return $this->hasMany(SupplierCertification::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function savedBy()
    {
        return $this->hasMany(SavedSupplier::class);
    }
}
