<?php

namespace Modules\Currencies\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Currency extends Model
{
    protected $casts = [
        'name' => DecodedText::class,
    ];

    use HasFactory;

    protected $table = 'currencies';
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'symbol',
        'decimal'
    ];

}