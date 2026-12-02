<?php

namespace Modules\DataView\Models;

use Modules\Core\Casts\DecodedText;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\DataView\Contracts\SavedFilter as SavedFilterContract;

class SavedFilter extends Model implements SavedFilterContract
{
    use HasFactory;

    /**
     * Deinfine model table name.
     *
     * @var string
     */
    protected $table = 'datagrid_saved_filters';

    /**
     * Fillable property for the model.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'src',
        'name',
        'applied',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'name' => DecodedText::class,
        'applied' => 'json',
    ];
}
