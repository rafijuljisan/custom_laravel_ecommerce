<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductFaq extends Model
{
    protected $fillable = ['product_id', 'faq_library_id', 'question', 'answer', 'sort_order'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function libraryFaq(): BelongsTo
    {
        return $this->belongsTo(FaqLibrary::class, 'faq_library_id');
    }
}
