<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'name',
        'email',
        'password',
        'phone',
        'role',
        'status',
        'hourly_rate',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'hourly_rate' => 'decimal:2',
    ];

    /**
     * User roles enumeration
     */
    const ROLES = [
        'admin' => 'Admin',
        'manager' => 'Manager',
        'cashier' => 'Cashier',
        'waiter' => 'Waiter',
        'bartender' => 'Bartender',
        'kitchen' => 'Kitchen Staff',
    ];

    /**
     * User status enumeration
     */
    const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    // Relationships

    /**
     * Get the tenant that owns the user.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the outlet that the user is assigned to.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Get the orders handled by this user.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the shifts worked by this user.
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    /**
     * Get the inventory transactions made by this user.
     */
    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /**
     * Get the expenses recorded by this user.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    // Accessors & Mutators

    /**
     * Get the user's role label.
     */
    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /**
     * Get the user's status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Get the user's full contact info.
     */
    public function getFullContactAttribute(): string
    {
        $contact = $this->email;
        if ($this->phone) {
            $contact .= ' | ' . $this->phone;
        }
        return $contact;
    }

    // Scopes

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to filter by role.
     */
    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope a query to filter by outlet.
     */
    public function scopeByOutlet($query, int $outletId)
    {
        return $query->where('outlet_id', $outletId);
    }

    /**
     * Scope a query to filter by tenant.
     */
    public function scopeByTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // Helper Methods

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is manager.
     */
    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /**
     * Check if user can manage outlet.
     */
    public function canManageOutlet(): bool
    {
        return in_array($this->role, ['admin', 'manager']);
    }

    /**
     * Check if user can handle orders.
     */
    public function canHandleOrders(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'cashier', 'waiter']);
    }

    /**
     * Check if user can access kitchen functions.
     */
    public function canAccessKitchen(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'kitchen']);
    }

    /**
     * Check if user can make drinks.
     */
    public function canMakeDrinks(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'bartender']);
    }

    /**
     * Check if user is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get current active shift.
     */
    public function getCurrentShift()
    {
        return $this
            ->shifts()
            ->where('status', 'active')
            ->whereNull('ended_at')
            ->first();
    }

    /**
     * Check if user is currently on shift.
     */
    public function isOnShift(): bool
    {
        return $this->getCurrentShift() !== null;
    }

    /**
     * Get user's permissions based on role.
     */
    public function getPermissions(): array
    {
        $permissions = [
            'admin' => [
                'manage_tenants',
                'manage_outlets',
                'manage_users',
                'manage_products',
                'handle_orders',
                'access_kitchen',
                'make_drinks',
                'view_reports',
                'manage_inventory',
                'manage_expenses',
                'manage_shifts',
            ],
            'manager' => [
                'manage_outlets',
                'manage_users',
                'manage_products',
                'handle_orders',
                'access_kitchen',
                'make_drinks',
                'view_reports',
                'manage_inventory',
                'manage_expenses',
                'manage_shifts',
            ],
            'cashier' => [
                'handle_orders',
                'view_reports',
                'manage_shifts',
            ],
            'waiter' => [
                'handle_orders',
                'manage_shifts',
            ],
            'bartender' => [
                'make_drinks',
                'handle_orders',
                'manage_shifts',
            ],
            'kitchen' => [
                'access_kitchen',
                'handle_orders',
                'manage_shifts',
            ],
        ];

        return $permissions[$this->role] ?? [];
    }

    /**
     * Check if user has specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->getPermissions());
    }

    /**
     * Get user's display name with role.
     */
    public function getDisplayName(): string
    {
        return $this->name . ' (' . $this->getRoleLabelAttribute() . ')';
    }
}
