<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'description',
        'image',
        'color',
        'is_active',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Default colors for categories
     */
    const DEFAULT_COLORS = [
        '#3B82F6',  // Blue
        '#EF4444',  // Red
        '#10B981',  // Green
        '#F59E0B',  // Yellow
        '#8B5CF6',  // Purple
        '#EC4899',  // Pink
        '#06B6D4',  // Cyan
        '#84CC16',  // Lime
        '#F97316',  // Orange
        '#6B7280',  // Gray
    ];

    /**
     * Boot method to handle model events.
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate slug when creating
        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });

        // Update slug when name changes
        static::updating(function ($category) {
            if ($category->isDirty('name')) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    // Relationships

    /**
     * Get the tenant that owns the category.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the products for the category.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Scopes

    /**
     * Scope a query to only include active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to filter by tenant.
     */
    public function scopeByTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Scope a query to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Scope a query to search by name.
     */
    public function scopeSearch($query, string $search)
    {
        return $query
            ->where('name', 'like', '%' . $search . '%')
            ->orWhere('description', 'like', '%' . $search . '%');
    }

    // Accessors

    /**
     * Get the category's image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        // If it's already a full URL, return as is
        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }

        // Otherwise, assume it's stored in storage and build URL
        return asset('storage/' . $this->image);
    }

    /**
     * Get the category's status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    /**
     * Get the category's products count.
     */
    public function getProductsCountAttribute(): int
    {
        return $this->products()->count();
    }

    /**
     * Get the category's active products count.
     */
    public function getActiveProductsCountAttribute(): int
    {
        return $this->products()->where('is_active', true)->count();
    }

    // Helper Methods

    /**
     * Check if category is active.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Check if category has products.
     */
    public function hasProducts(): bool
    {
        return $this->products()->exists();
    }

    /**
     * Check if category has active products.
     */
    public function hasActiveProducts(): bool
    {
        return $this->products()->where('is_active', true)->exists();
    }

    /**
     * Get products by type.
     */
    public function getProductsByType(string $type): \Illuminate\Database\Eloquent\Collection
    {
        return $this->products()->where('type', $type)->get();
    }

    /**
     * Get food products.
     */
    public function getFoodProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->getProductsByType('food');
    }

    /**
     * Get beverage products.
     */
    public function getBeverageProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->getProductsByType('beverage');
    }

    /**
     * Get alcoholic products.
     */
    public function getAlcoholicProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->products()->where('is_alcoholic', true)->get();
    }

    /**
     * Generate a unique slug for the category.
     */
    public function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while (self::where('tenant_id', $this->tenant_id)
                ->where('slug', $slug)
                ->where('id', '!=', $this->id ?? 0)
                ->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Toggle category status.
     */
    public function toggleStatus(): bool
    {
        $this->is_active = !$this->is_active;
        return $this->save();
    }

    /**
     * Get random color from default colors.
     */
    public static function getRandomColor(): string
    {
        return self::DEFAULT_COLORS[array_rand(self::DEFAULT_COLORS)];
    }

    /**
     * Set next sort order.
     */
    public function setNextSortOrder(): void
    {
        $maxSortOrder = self::where('tenant_id', $this->tenant_id)->max('sort_order') ?? 0;
        $this->sort_order = $maxSortOrder + 1;
    }

    /**
     * Move category up in sort order.
     */
    public function moveUp(): bool
    {
        $previousCategory = self::where('tenant_id', $this->tenant_id)
            ->where('sort_order', '<', $this->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($previousCategory) {
            $tempOrder = $this->sort_order;
            $this->sort_order = $previousCategory->sort_order;
            $previousCategory->sort_order = $tempOrder;

            return $this->save() && $previousCategory->save();
        }

        return false;
    }

    /**
     * Move category down in sort order.
     */
    public function moveDown(): bool
    {
        $nextCategory = self::where('tenant_id', $this->tenant_id)
            ->where('sort_order', '>', $this->sort_order)
            ->orderBy('sort_order', 'asc')
            ->first();

        if ($nextCategory) {
            $tempOrder = $this->sort_order;
            $this->sort_order = $nextCategory->sort_order;
            $nextCategory->sort_order = $tempOrder;

            return $this->save() && $nextCategory->save();
        }

        return false;
    }

    /**
     * Get category statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_products' => $this->products()->count(),
            'active_products' => $this->products()->where('is_active', true)->count(),
            'food_products' => $this->products()->where('type', 'food')->count(),
            'beverage_products' => $this->products()->where('type', 'beverage')->count(),
            'alcoholic_products' => $this->products()->where('is_alcoholic', true)->count(),
            'out_of_stock' => $this->products()->where('stock_quantity', '<=', 0)->count(),
            'low_stock' => $this->products()->whereColumn('stock_quantity', '<=', 'min_stock')->count(),
        ];
    }

    /**
     * Get route key name for model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
