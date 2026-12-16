<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Page extends Model
{
    /** @use HasFactory<\Database\Factories\PageFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_PAGE = 'page';

    public const TYPE_DATABASE = 'database';

    protected static function booted(): void
    {
        static::creating(function (self $page): void {
            $page->uuid ??= (string) Str::uuid();
        });

        static::deleted(function (self $page): void {
            if ($page->isForceDeleting()) {
                return;
            }

            $page->descendants()->each->delete();
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'workspace_id',
        'parent_id',
        'type',
        'title',
        'icon',
        'position',
        'properties',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(PageContent::class);
    }

    public function content(): HasOne
    {
        return $this->hasOne(PageContent::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(PageSnapshot::class);
    }

    /**
     * @return Collection<int, self>
     */
    public function descendants(): Collection
    {
        return $this->children()->withTrashed()->get()
            ->flatMap(fn (self $child): Collection => collect([$child])->merge($child->descendants()));
    }

    /**
     * @return list<int>
     */
    public function descendantIds(): array
    {
        return $this->descendants()->pluck('id')->all();
    }
}
