<?php

namespace Modules\Website\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Model;

class ContactQuery extends Model
{
    protected $casts = [
        'last_name' => DecodedText::class,
        'first_name' => DecodedText::class,
        'message' => DecodedText::class,
    ];

    protected $fillable = ['first_name', 'last_name', 'email', 'message'];
}
