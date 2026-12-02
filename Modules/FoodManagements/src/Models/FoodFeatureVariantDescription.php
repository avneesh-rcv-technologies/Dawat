<?php

namespace Modules\FoodManagements\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FoodFeatureVariantDescription extends Model
{
    protected $casts = [
        'description' => DecodedText::class,
    ];

    protected $table = 'food_feature_variant_descriptions';

    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = null;

    protected $fillable = [
        'variant_id',
        'lang_code',
        'description',
    ];

    public function variant()
    {
        return $this->belongsTo(FoodFeatureVariant::class, 'variant_id');
    }

    protected function setKeysForSaveQuery($query): Builder
    {
        return $query
            ->where('variant_id', $this->getOriginal('variant_id', $this->variant_id))
            ->where('lang_code', $this->getOriginal('lang_code', $this->lang_code));
    }

}
