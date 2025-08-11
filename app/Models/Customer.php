<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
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
        'email',
        'phone',
        'date_of_birth',
        'address',
        'loyalty_points',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date_of_birth' => 'date',
        'loyalty_points' => 'integer',
    ];

    /**
     * Customer tiers based on loyalty points
     */
    const TIERS = [
        'bronze' => ['min' => 0, 'max' => 499, 'label' => 'Bronze', 'discount' => 0],
        'silver' => ['min' => 500, 'max' => 1499, 'label' => 'Silver', 'discount' => 5],
        'gold' => ['min' => 1500, 'max' => 2999, 'label' => 'Gold', 'discount' => 10],
        'platinum' => ['min' => 3000, 'max' => null, 'label' => 'Platinum', 'discount' => 15],
    ];

    // Relationships

    /**
     * Get the tenant that owns the customer.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the orders for the customer.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Scopes

    /**
     * Scope a query to filter by tenant.
     */
    public function scopeByTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Scope a query to search customers by name, email, or phone.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q
                ->where('name', 'like', '%' . $search . '%')
                ->orWhere('email', 'like', '%' . $search . '%')
                ->orWhere('phone', 'like', '%' . $search . '%');
        });
    }

    /**
     * Scope a query to filter by loyalty tier.
     */
    public function scopeByTier($query, string $tier)
    {
        if (!isset(self::TIERS[$tier])) {
            return $query;
        }

        $tierData = self::TIERS[$tier];
        $query->where('loyalty_points', '>=', $tierData['min']);

        if ($tierData['max'] !== null) {
            $query->where('loyalty_points', '<=', $tierData['max']);
        }

        return $query;
    }

    /**
     * Scope a query to filter customers with birthdays this month.
     */
    public function scopeBirthdayThisMonth($query)
    {
        return $query
            ->whereMonth('date_of_birth', Carbon::now()->month)
            ->whereNotNull('date_of_birth');
    }

    /**
     * Scope a query to filter customers with birthdays today.
     */
    public function scopeBirthdayToday($query)
    {
        return $query
            ->whereMonth('date_of_birth', Carbon::now()->month)
            ->whereDay('date_of_birth', Carbon::now()->day)
            ->whereNotNull('date_of_birth');
    }

    // Accessors

    /**
     * Get the customer's age.
     */
    public function getAgeAttribute(): ?int
    {
        if (!$this->date_of_birth) {
            return null;
        }

        return Carbon::parse($this->date_of_birth)->age;
    }

    /**
     * Get the customer's loyalty tier.
     */
    public function getTierAttribute(): string
    {
        foreach (self::TIERS as $tier => $data) {
            if ($this->loyalty_points >= $data['min'] &&
                    ($data['max'] === null || $this->loyalty_points <= $data['max'])) {
                return $tier;
            }
        }

        return 'bronze';
    }

    /**
     * Get the customer's tier label.
     */
    public function getTierLabelAttribute(): string
    {
        return self::TIERS[$this->tier]['label'];
    }

    /**
     * Get the customer's tier discount percentage.
     */
    public function getTierDiscountAttribute(): int
    {
        return self::TIERS[$this->tier]['discount'];
    }

    /**
     * Get the customer's full contact info.
     */
    public function getFullContactAttribute(): string
    {
        $contact = [];

        if ($this->email) {
            $contact[] = $this->email;
        }

        if ($this->phone) {
            $contact[] = $this->phone;
        }

        return implode(' | ', $contact);
    }

    /**
     * Get the customer's initials.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        $initials = '';

        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= strtoupper($word[0]);
            }
        }

        return $initials ?: 'C';
    }

    /**
     * Check if today is customer's birthday.
     */
    public function getIsBirthdayTodayAttribute(): bool
    {
        if (!$this->date_of_birth) {
            return false;
        }

        $today = Carbon::now();
        $birthday = Carbon::parse($this->date_of_birth);

        return $today->month === $birthday->month &&
            $today->day === $birthday->day;
    }

    /**
     * Get days until next birthday.
     */
    public function getDaysUntilBirthdayAttribute(): ?int
    {
        if (!$this->date_of_birth) {
            return null;
        }

        $today = Carbon::now();
        $birthday = Carbon::parse($this->date_of_birth)->year($today->year);

        // If birthday already passed this year, calculate for next year
        if ($birthday->lt($today)) {
            $birthday->addYear();
        }

        return $today->diffInDays($birthday);
    }

    // Helper Methods

    /**
     * Add loyalty points to customer.
     */
    public function addLoyaltyPoints(int $points): bool
    {
        $this->loyalty_points += $points;
        return $this->save();
    }

    /**
     * Deduct loyalty points from customer.
     */
    public function deductLoyaltyPoints(int $points): bool
    {
        $this->loyalty_points = max(0, $this->loyalty_points - $points);
        return $this->save();
    }

    /**
     * Calculate loyalty points earned from order amount.
     */
    public static function calculateLoyaltyPoints(float $orderAmount, int $pointsPerDollar = 1): int
    {
        return (int) floor($orderAmount * $pointsPerDollar);
    }

    /**
     * Get customer's order history statistics.
     */
    public function getOrderStats(): array
    {
        $orders = $this->orders();

        return [
            'total_orders' => $orders->count(),
            'completed_orders' => $orders->where('status', 'completed')->count(),
            'total_spent' => $orders->where('status', 'completed')->sum('total_amount'),
            'average_order_value' => $orders->where('status', 'completed')->avg('total_amount') ?? 0,
            'last_order_date' => $orders->latest()->first()?->created_at,
            'favorite_items' => $this->getFavoriteItems(),
        ];
    }

    /**
     * Get customer's favorite items based on order history.
     */
    public function getFavoriteItems(int $limit = 5): array
    {
        return $this
            ->orders()
            ->where('status', 'completed')
            ->with('orderItems.product')
            ->get()
            ->flatMap(function ($order) {
                return $order->orderItems;
            })
            ->groupBy('product.name')
            ->map(function ($items) {
                return [
                    'product_name' => $items->first()->product->name,
                    'quantity' => $items->sum('quantity'),
                    'total_spent' => $items->sum('total_price'),
                ];
            })
            ->sortByDesc('quantity')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * Check if customer is a regular (has more than X orders).
     */
    public function isRegular(int $minimumOrders = 5): bool
    {
        return $this->orders()->where('status', 'completed')->count() >= $minimumOrders;
    }

    /**
     * Check if customer is a VIP (platinum tier).
     */
    public function isVip(): bool
    {
        return $this->tier === 'platinum';
    }

    /**
     * Get next tier requirements.
     */
    public function getNextTierRequirements(): ?array
    {
        $currentTier = $this->tier;
        $tiers = array_keys(self::TIERS);
        $currentIndex = array_search($currentTier, $tiers);

        if ($currentIndex === false || $currentIndex === count($tiers) - 1) {
            return null;  // Already at highest tier
        }

        $nextTier = $tiers[$currentIndex + 1];
        $nextTierData = self::TIERS[$nextTier];
        $pointsNeeded = $nextTierData['min'] - $this->loyalty_points;

        return [
            'tier' => $nextTier,
            'label' => $nextTierData['label'],
            'points_needed' => max(0, $pointsNeeded),
            'current_points' => $this->loyalty_points,
            'target_points' => $nextTierData['min'],
        ];
    }

    /**
     * Format phone number for display.
     */
    public function getFormattedPhone(): ?string
    {
        if (!$this->phone) {
            return null;
        }

        // Basic formatting - you can customize this based on your region
        $phone = preg_replace('/\D/', '', $this->phone);

        if (strlen($phone) >= 10) {
            return preg_replace('/(\d{3})(\d{3})(\d{4})/', '($1) $2-$3', $phone);
        }

        return $this->phone;
    }

    /**
     * Get customer's lifetime value.
     */
    public function getLifetimeValue(): float
    {
        return $this
            ->orders()
            ->where('status', 'completed')
            ->sum('total_amount');
    }

    /**
     * Send birthday greeting (placeholder for notification).
     */
    public function sendBirthdayGreeting(): void
    {
        // This would integrate with your notification system
        // Example: dispatch birthday notification job
        // BirthdayGreetingJob::dispatch($this);
    }
}
