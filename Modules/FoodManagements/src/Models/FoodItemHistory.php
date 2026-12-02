<?php

namespace Modules\FoodManagements\Models;

use Illuminate\Database\Eloquent\Model;

class FoodItemHistory extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public function foodItem()
    {
        return $this->belongsTo(FoodItem::class);
    }

    public function actor()
    {
        return $this->morphTo();
    }
}
