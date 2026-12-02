<?php

namespace Modules\FoodManagements\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FoodTag extends Model
{
    protected $casts = [
        'name' => DecodedText::class,
    ];

    use HasFactory;

    protected $table = 'food_tags';

    protected $fillable = [
        'name',
        'slug',
    ];

    public function items()
    {
        return $this->belongsToMany(
            FoodItem::class,
            'food_item_tags'
        );
    }
}
