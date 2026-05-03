<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\Fit;

class Banner extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = [];

    // Generate a small preview for the Admin table
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
              ->fit(Fit::Crop, 300, 100) // Wide aspect ratio for banners
              ->nonQueued();
    }
}
