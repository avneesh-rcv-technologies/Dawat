<?php

namespace Modules\Orders\Models;

use Modules\Core\Casts\DecodedText;
use Modules\Orders\Models\Order;
use Modules\FoodManagements\Models\FoodItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $fillable = [
        'allergen_snapshot',
        'serving_option_id', 'serve_type', 'serving_name', 'guest_count', 'selected_option_snapshot',
        'tax_amount', 'discount_amount', 'final_price', 'is_tax_inclusive', 'tax_breakdown',
        'delivery_fee', 'estimated_delivery_minutes', 'estimated_delivery_at',
        'order_id',
        'item_type',
        'item_id',
        'item_name',
        'sku',
        'price',
        'quantity',
        'tax_rate',
        'selected_options',
        'special_instructions',
        'total_price'
    ];

    protected $casts = [
        'serving_name' => DecodedText::class,
        'item_name' => DecodedText::class,
        'special_instructions' => DecodedText::class,
        'allergen_snapshot' => 'array',
        'serving_option_id' => 'integer', 'guest_count' => 'integer', 'selected_option_snapshot' => 'array',
        'tax_amount' => 'decimal:2', 'discount_amount' => 'decimal:2', 'final_price' => 'decimal:2',
        'is_tax_inclusive' => 'boolean', 'tax_breakdown' => 'array', 'delivery_fee' => 'decimal:2',
        'estimated_delivery_minutes' => 'integer', 'estimated_delivery_at' => 'datetime',
        'selected_options' => 'array',
        'price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'total_price' => 'decimal:2'
    ];

    /* ================= Relationships ================= */

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Polymorphic relationship to item (FoodItem, Product, etc.)
     * Usage examples:
     * - For FoodItem: $orderItem->item_type = 'Modules\FoodManagements\Models\FoodItem'; $orderItem->item_id = $foodItemId;
     */
    public function item()
    {
        return $this->morphTo();
    }

    /**
     * Legacy relationship for backward compatibility
     * @deprecated Use item() instead
     */
    public function foodItem()
    {
        return $this->morphTo('item');
    }

    /* ================= Accessors & Mutators ================= */

    public function getTotalAttribute()
    {
        return $this->total_price;
    }

    public function getSubtotalAttribute()
    {
        return $this->selected_option_snapshot !== null ? $this->total_price : $this->price * $this->quantity;
    }

    public function getOptionsTotal()
    {
        if (!$this->selected_options) {
            return 0;
        }

        $total = 0;
        foreach ($this->selected_options as $option) {
            $total += $option['price'] ?? 0;
        }
        
        return $total * $this->quantity;
    }

    public function getTaxAmount()
    {
        if ($this->tax_amount !== null) return (float) $this->tax_amount;
        return ($this->total_price * $this->tax_rate) / 100;
    }

    /* ================= Helpers ================= */

    public function calculateTotalPrice()
    {
        if ($this->selected_option_snapshot !== null) {
            $units = ($this->selected_option_snapshot['pricing_basis'] ?? null) === 'per_person' ? $this->guest_count : $this->quantity;
            return round((float) $this->price * (int) $units, 2);
        }
        $basePrice = $this->price * $this->quantity;
        $optionsPrice = $this->getOptionsTotal();
        
        return $basePrice + $optionsPrice;
    }

    public function getFormattedOptions()
    {
        if (!$this->selected_options) {
            return '';
        }

        $formatted = [];
        foreach ($this->selected_options as $option) {
            $formatted[] = ($option['name'] ?? 'Option') . ' (+$' . number_format($option['price'] ?? 0, 2) . ')';
        }

        return implode(', ', $formatted);
    }

    /* ================= Boot Method ================= */

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($orderItem) {
            if ($orderItem->total_price === null) {
                $orderItem->total_price = $orderItem->calculateTotalPrice();
            }
        });
    }
}
