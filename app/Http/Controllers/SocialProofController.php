<?php

namespace App\Http\Controllers;

use App\Services\SocialProofImage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SocialProofController extends Controller
{
    public function show(int $media)
    {
        $record = Media::query()
            ->where('id', $media)
            ->where('collection_name', 'social_proof')
            ->firstOrFail();

        $product = $record->model;
        abort_unless($product && $product->is_active, 404);

        $resolved = SocialProofImage::resolve($record);
        abort_if($resolved === null, 404);

        [$path, $mime] = $resolved;

        return response()->file($path, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="proof.' . pathinfo($path, PATHINFO_EXTENSION) . '"',
            // The ?v= signature in the URL changes with the watermark settings, so long caching is safe.
            'Cache-Control'       => 'public, max-age=31536000, immutable',
            'X-Robots-Tag'        => 'noindex, noimageindex',
        ]);
    }
}
