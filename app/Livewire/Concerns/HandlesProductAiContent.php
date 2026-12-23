<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Services\ProductContentAiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait HandlesProductAiContent
{
    public string $ai_draft    = '';
    public string $ai_language = 'mixed';
    public ?array $ai_copy     = null;
    public ?array $ai_details  = null;

    public function loadCurrentAsDraft(): void
    {
        $lines = [$this->name, strip_tags($this->short_description), strip_tags(str_replace('<', ' <', $this->description))];

        foreach ($this->pending_attributes as $attr) {
            $lines[] = $attr['key'] . ': ' . $attr['value'];
        }

        $this->ai_draft = trim(implode("\n", array_filter($lines)));
    }

    public function generateAiCopy(): void
    {
        $this->validate([
            'ai_draft'    => 'required|string|min:30|max:10000',
            'ai_language' => 'required|in:mixed,bn,en',
        ], [], ['ai_draft' => 'draft']);

        $this->runAi(function (ProductContentAiService $ai) {
            $copy = $ai->copy($this->ai_draft, $this->ai_language);
            $copy['description'] = ProductContentAiService::cleanHtml($copy['description']);

            $this->ai_copy    = $copy;
            $this->ai_details = null;
        });
    }

    public function applyAiCopy(): void
    {
        $this->validate([
            'ai_copy.title'             => 'required|string|max:255',
            'ai_copy.short_description' => 'required|string|max:2000',
            'ai_copy.meta_title'        => 'nullable|string|max:255',
            'ai_copy.meta_description'  => 'nullable|string|max:255',
            'ai_copy.meta_keywords'     => 'nullable|string|max:255',
        ]);

        $copy = $this->ai_copy;

        $this->name              = $copy['title'];
        $this->short_description = '<p>' . e($copy['short_description']) . '</p>';
        $this->description       = ProductContentAiService::cleanHtml($copy['description']);
        $this->meta_title        = $copy['meta_title'];
        $this->meta_description  = $copy['meta_description'];
        $this->meta_keywords     = $copy['meta_keywords'];

        // Existing products keep their URL so links and ads do not break.
        if (! $this->isEditMode) {
            $this->slug = $this->uniqueAiSlug($copy['slug_en'] ?: $copy['title']);
        }

        $this->dispatch('rte-set-content', model: 'short_description', html: $this->short_description);
        $this->dispatch('rte-set-content', model: 'description', html: $this->description);

        $this->ai_copy = null;
        $this->generateAiDetails();
    }

    public function generateAiDetails(): void
    {
        $source = trim($this->ai_draft . "\n" . $this->name . "\n" . strip_tags(str_replace('<', ' <', $this->description)));

        if (mb_strlen($source) < 30) {
            $this->addError('ai', 'Add a draft or description first.');

            return;
        }

        $this->runAi(function (ProductContentAiService $ai) use ($source) {
            $faqs   = array_values($this->pending_faqs);
            $specs  = array_values($this->pending_attributes);
            $result = $ai->details($source, $this->ai_language, $faqs, $specs);
            $same   = fn (string $a, string $b) => mb_strtolower(trim($a)) === mb_strtolower(trim($b));

            $this->ai_details = [
                'new_faqs' => collect($result['new_faqs'])
                    ->filter(fn ($f) => ! empty($f['question']) && ! empty($f['answer']))
                    ->reject(fn ($f) => collect($faqs)->contains(fn ($old) => $same($old['question'], $f['question'])))
                    ->map(fn ($f) => ['question' => $f['question'], 'answer' => $f['answer'], 'selected' => true])
                    ->values()->all(),
                'faq_updates' => collect($result['faq_updates'])
                    ->filter(fn ($f) => isset($faqs[$f['index'] ?? -1]) && ! empty($f['question']) && ! empty($f['answer']))
                    ->map(fn ($f) => [
                        'old'      => $faqs[$f['index']]['question'],
                        'question' => $f['question'],
                        'answer'   => $f['answer'],
                        'selected' => false,
                    ])->values()->all(),
                'new_specs' => collect($result['new_specs'])
                    ->filter(fn ($s) => ! empty($s['key']) && ! empty($s['value']))
                    ->reject(fn ($s) => collect($specs)->contains(fn ($old) => $same($old['key'], $s['key'])))
                    ->map(fn ($s) => ['key' => $s['key'], 'value' => $s['value'], 'selected' => true])
                    ->values()->all(),
                'spec_updates' => collect($result['spec_updates'])
                    ->filter(fn ($s) => isset($specs[$s['index'] ?? -1]) && ! empty($s['key']) && ! empty($s['value']))
                    ->map(fn ($s) => [
                        'old_key'   => $specs[$s['index']]['key'],
                        'old_value' => $specs[$s['index']]['value'],
                        'key'       => $s['key'],
                        'value'     => $s['value'],
                        'selected'  => false,
                    ])->values()->all(),
            ];
        });
    }

    public function applyAiDetails(): void
    {
        if (! $this->ai_details) {
            return;
        }

        $picked = fn (string $group) => collect($this->ai_details[$group] ?? [])->filter(fn ($row) => ! empty($row['selected']));

        foreach ($picked('faq_updates') as $row) {
            foreach ($this->pending_faqs as $i => $faq) {
                if ($faq['question'] === $row['old']) {
                    $this->pending_faqs[$i] = [
                        'id'             => $faq['id'] ?? null,
                        'question'       => Str::limit(trim($row['question']), 252),
                        'answer'         => Str::limit(trim($row['answer']), 4990),
                        'faq_library_id' => null, // text now differs from the library copy
                    ];
                    break;
                }
            }
        }

        foreach ($picked('new_faqs') as $row) {
            if (trim($row['question']) !== '' && trim($row['answer']) !== '') {
                $this->pending_faqs[] = [
                    'id'             => null,
                    'question'       => Str::limit(trim($row['question']), 252),
                    'answer'         => Str::limit(trim($row['answer']), 4990),
                    'faq_library_id' => null,
                ];
            }
        }

        foreach ($picked('spec_updates') as $row) {
            foreach ($this->pending_attributes as $i => $attr) {
                if ($attr['key'] === $row['old_key'] && $attr['value'] === $row['old_value']) {
                    $this->pending_attributes[$i] = [
                        'key'   => Str::limit(trim($row['key']), 252),
                        'value' => Str::limit(trim($row['value']), 252),
                    ];
                    break;
                }
            }
        }

        foreach ($picked('new_specs') as $row) {
            if (trim($row['key']) !== '' && trim($row['value']) !== '') {
                $this->pending_attributes[] = [
                    'key'   => Str::limit(trim($row['key']), 252),
                    'value' => Str::limit(trim($row['value']), 252),
                ];
            }
        }

        $this->cancelFaqEdit();
        $this->cancelAttributeEdit();
        $this->ai_details = null;

        session()->flash('success', 'Added to the form. Save the product to keep the changes.');
    }

    public function discardAi(): void
    {
        $this->ai_copy    = null;
        $this->ai_details = null;
    }

    private function runAi(\Closure $callback): void
    {
        $this->resetErrorBag('ai');
        set_time_limit(120);

        try {
            $callback(app(ProductContentAiService::class));
        } catch (\Throwable $e) {
            Log::warning('Product AI content failed: ' . $e->getMessage());
            $this->addError('ai', Str::limit($e->getMessage(), 200));
        }
    }

    private function uniqueAiSlug(string $text): string
    {
        $base = Str::limit(Str::slug($text), 200, '') ?: 'product';
        $slug = $base;
        $n    = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
