<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'title'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_NURSE = 'nurse';

    public const ROLE_DOCTOR = 'doctor';

    public const ROLE_FRONTDESK = 'frontdesk';

    /** A clinic manager (not clinical): always has every inventory permission. Only the owner can grant permissions to others. */
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [self::ROLE_NURSE, self::ROLE_DOCTOR, self::ROLE_FRONTDESK, self::ROLE_ADMIN];

    /**
     * What a staff member can be allowed to do in inventory, sales and purchasing. Off for everybody until the administrator
     * ticks it. Enforced by the `permission:` route middleware, so a person without one gets a 403 and not just a hidden button.
     */
    public const PERMISSIONS = [
        'view_inventory' => ['group' => 'stock', 'label' => 'View stock and items', 'help' => 'Can see items, stock levels, low-stock and expiry lists.'],
        'manage_items' => ['group' => 'stock', 'label' => 'Add and edit items', 'help' => 'Can create items, change names, selling prices, thresholds and expiry dates. Cannot change stock quantities.'],
        'see_costs' => ['group' => 'stock', 'label' => 'See cost prices and profit', 'help' => 'Can see what items cost to buy, stock value at cost and profit figures. Without it only selling prices are shown.'],
        'stock_adjustments' => ['group' => 'stock', 'label' => 'Add to stock counts', 'help' => 'Can correct stock upwards when the shelf holds more than the system says. Every change is logged with a reason.'],
        'stock_reductions' => ['group' => 'stock', 'label' => 'Remove from stock counts', 'help' => 'Can correct stock downwards. Kept separate from adding because it is how stock quietly goes missing. Every change is logged.'],
        'write_off_stock' => ['group' => 'stock', 'label' => 'Write off damaged, expired and used stock', 'help' => 'Can record broken, expired, lost, free or in-clinic use of stock, with a reason.'],
        'count_stock' => ['group' => 'stock', 'label' => 'Do the daily stock count', 'help' => 'Can enter the physical count each day. Differences are applied to stock when the count is finalised and logged.'],
        'view_stock_movements' => ['group' => 'stock', 'label' => 'See how stock moves', 'help' => 'Can open the full movement ledger and the daily stock report: what came in, went out and why.'],

        'manage_vendors' => ['group' => 'purchasing', 'label' => 'Manage vendors', 'help' => 'Can add and edit suppliers, and see what is owed to them.'],
        'record_vendor_payments' => ['group' => 'purchasing', 'label' => 'Record payments to vendors', 'help' => 'Can record money paid to a supplier, which reduces what is owed.'],
        'manage_orders' => ['group' => 'purchasing', 'label' => 'Create and send purchase orders', 'help' => 'Can raise, send and cancel purchase orders to vendors.'],
        'receive_stock' => ['group' => 'purchasing', 'label' => 'Receive deliveries', 'help' => 'Can book in goods from a vendor (against an order or not). This adds to stock and to what is owed.'],

        'make_sales' => ['group' => 'sales', 'label' => 'Make sales', 'help' => 'Can sell items and print the receipt.'],
        'view_sales_history' => ['group' => 'sales', 'label' => 'See their own sales', 'help' => 'Can open the sales history, limited to sales they made.'],
        'view_all_sales' => ['group' => 'sales', 'label' => 'See all sales', 'help' => 'Can see every sale, who made it and the totals, and export them.'],
        'give_discounts' => ['group' => 'sales', 'label' => 'Give discounts', 'help' => 'Can take money off a sale. Without it the discount box is not shown. Discounts are recorded with who gave them.'],
        'reprint_receipts' => ['group' => 'sales', 'label' => 'Reprint receipts', 'help' => 'Can print an old receipt again. Every reprint is logged.'],
        'process_returns' => ['group' => 'sales', 'label' => 'Process returns and refunds', 'help' => 'Can take goods back and refund a customer. Every return is logged with who did it.'],

        'dispense_prescriptions' => ['group' => 'clinic', 'label' => 'Dispense prescriptions', 'help' => 'Can see drugs prescribed to patients and sell them against the visit. Sees the prescribed drugs only, never clinical notes.'],
    ];

    /** The headings the permissions are shown under, in order. */
    public const PERMISSION_GROUPS = [
        'stock' => 'Stock',
        'purchasing' => 'Purchasing',
        'sales' => 'Sales and receipts',
        'clinic' => 'Link to the clinic',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isNurse(): bool
    {
        return $this->role === self::ROLE_NURSE;
    }

    public function isDoctor(): bool
    {
        return $this->role === self::ROLE_DOCTOR;
    }

    /** Nurses and doctors may read clinical notes; front desk sees demographics and queue only. */
    public function canViewClinical(): bool
    {
        return $this->hasRole(self::ROLE_NURSE, self::ROLE_DOCTOR);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** The one person who owns the clinic's account: registers first, and alone manages staff, access and passwords. */
    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    /** The owner and administrators are never limited in inventory, sales or purchasing. */
    public function hasFullAccess(): bool
    {
        return $this->isOwner() || $this->isAdmin();
    }

    /** The permission list as the screens show it, grouped. */
    public static function permissionCatalog(): array
    {
        $groups = [];
        foreach (self::PERMISSION_GROUPS as $key => $title) {
            $groups[] = ['key' => $key, 'title' => $title, 'items' => collect(self::PERMISSIONS)->filter(fn ($p) => $p['group'] === $key)
                ->map(fn ($p, $name) => ['name' => $name, 'label' => $p['label'], 'help' => $p['help']])->values()];
        }

        return $groups;
    }

    /** Owners and administrators always have every permission; everybody else only what was ticked for them. */
    public function hasPermission(string $permission): bool
    {
        return $this->hasFullAccess() || in_array($permission, (array) $this->permissions, true);
    }

    /** Whether this person has at least one of these. */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function canSeeCosts(): bool
    {
        return $this->hasPermission('see_costs');
    }

    /** Has any inventory permission at all, so the Inventory section is shown. */
    public function hasInventoryAccess(): bool
    {
        return $this->hasFullAccess() || ! empty(array_intersect(array_keys(self::PERMISSIONS), (array) $this->permissions));
    }

    /** Replace this person's permissions with exactly these (unknown names are dropped). */
    public function grantOnly(array $permissions): void
    {
        $this->forceFill(['permissions' => array_values(array_intersect(array_keys(self::PERMISSIONS), $permissions))])->save();
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_NURSE => 'nursing',
            self::ROLE_DOCTOR => 'doctor',
            self::ROLE_ADMIN => 'inventory.overview',
            default => 'dashboard',
        };
    }
}
