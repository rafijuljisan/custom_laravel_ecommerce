<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaqLibrary extends Model
{
    protected $table = 'faq_library';

    protected $fillable = ['question', 'answer'];

    public function productFaqs(): HasMany
    {
        return $this->hasMany(ProductFaq::class, 'faq_library_id');
    }
}
