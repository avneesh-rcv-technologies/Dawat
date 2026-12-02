<?php

namespace Modules\Faq\Models;

use Modules\Core\Casts\DecodedText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Blogs\Models\Blog;

class Faq extends Model
{
    protected $casts = [
        'group_name' => DecodedText::class,
        'question' => DecodedText::class,
    ];

    protected $fillable = ['question', 'answer', 'sort_order', 'group_name'];

    public function blogs()
    {
        return $this->belongsToMany(Blog::class, 'faq_blog');
    }
}
