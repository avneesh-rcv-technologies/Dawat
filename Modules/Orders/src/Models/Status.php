<?php

namespace Modules\Orders\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Status extends Model
{
    protected $casts = [
        'name' => DecodedText::class,
    ];

    use HasFactory;

    protected $table = 'statuses';

    protected $fillable = [
        'name',
        'type_code',
        'status_code',
        'new',
        'color'
    ];

}