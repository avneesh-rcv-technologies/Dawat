<?php

namespace Modules\FoodManagements\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FoodOption extends Model
{
    use HasFactory;

    protected $table = 'food_options';

    protected $fillable = [
        'food_option_group_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'name' => DecodedText::class,
        'is_active' => 'boolean',
    ];

    public function optionGroup()
    {
        return $this->belongsTo(FoodOptionGroup::class);
    }

    public function foodItems()
    {
        return $this->belongsToMany(FoodItem::class, 'food_item_options')
                    ->withPivot('price')
                    ->withTimestamps();
    }

    public function getPriceForFoodItem($foodItemId)
    {
        $pivot = $this->foodItems()->where('food_item_id', $foodItemId)->first();
        return $pivot ? $pivot->pivot->price : 0;
    }
}
