<div class="admin-card space-y-4">
    <div>
        <h2 class="admin-card-title">AI Content Writer</h2>
        <p class="admin-card-sub">Paste your rough notes with every product detail. Check all AI text before publishing.</p>
    </div>

    <textarea wire:model="ai_draft" rows="6" maxlength="10000" class="admin-input" placeholder="Product name, ingredients, size, usage, benefits, warranty…"></textarea>
    @error('ai_draft') <p class="admin-error">{{ $message }}</p> @enderror

    <div class="flex flex-wrap items-center gap-2">
        <select wire:model="ai_language" class="admin-input" style="width:auto">
            <option value="mixed">Mostly Bangla + English terms</option>
            <option value="bn">Bangla only</option>
            <option value="en">English</option>
        </select>
        <button type="button" wire:click="generateAiCopy" wire:loading.attr="disabled" class="admin-btn admin-btn-primary">Optimize with AI</button>
        <button type="button" wire:click="generateAiDetails" wire:loading.attr="disabled" class="admin-btn admin-btn-secondary">FAQs &amp; specs only</button>
        @if ($isEditMode)
            <button type="button" wire:click="loadCurrentAsDraft" class="admin-btn text-gray-500">Use current content</button>
        @endif
    </div>

    <p wire:loading wire:target="generateAiCopy,applyAiCopy,generateAiDetails" class="text-sm font-medium text-primary-600">AI is writing, please wait…</p>
    @error('ai') <p class="admin-error">{{ $message }}</p> @enderror

    @if ($ai_copy)
        <div class="space-y-3 rounded-lg border border-primary-200 bg-primary-50 p-4">
            @foreach (['title' => 'Title', 'short_description' => 'Short description', 'meta_title' => 'SEO title', 'meta_description' => 'SEO description', 'meta_keywords' => 'SEO keywords'] as $field => $label)
                <div>
                    <label class="admin-label">{{ $label }}</label>
                    <textarea wire:model="ai_copy.{{ $field }}" rows="{{ in_array($field, ['short_description', 'meta_description']) ? 3 : 2 }}" class="admin-input"></textarea>
                    @error('ai_copy.' . $field) <p class="admin-error">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <div>
                <label class="admin-label">Full description <span class="font-normal text-gray-400">· editable in the main editor after applying</span></label>
                <div class="max-h-72 space-y-2 overflow-y-auto rounded-lg border border-gray-200 bg-white p-3 text-sm [&_h2]:font-bold [&_h3]:font-semibold [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                    {!! \App\Services\ProductContentAiService::cleanHtml($ai_copy['description']) !!}
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="applyAiCopy" wire:loading.attr="disabled" class="admin-btn admin-btn-primary">Confirm &amp; generate FAQs/specs</button>
                <button type="button" wire:click="generateAiCopy" wire:loading.attr="disabled" class="admin-btn admin-btn-secondary">Regenerate</button>
                <button type="button" wire:click="discardAi" class="admin-btn text-gray-500">Discard</button>
            </div>
        </div>
    @endif

    @if ($ai_details)
        <div class="space-y-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
            @foreach (['new_faqs' => 'New FAQs', 'faq_updates' => 'Suggested FAQ improvements', 'new_specs' => 'New specifications', 'spec_updates' => 'Suggested specification improvements'] as $group => $heading)
                @if (! empty($ai_details[$group]))
                    <div class="space-y-2">
                        <h3 class="text-sm font-semibold text-gray-900">{{ $heading }}</h3>

                        @foreach ($ai_details[$group] as $i => $row)
                            <div wire:key="ai-{{ $group }}-{{ $i }}" class="flex gap-2 rounded-lg border border-gray-200 bg-white p-3">
                                <input type="checkbox" wire:model="ai_details.{{ $group }}.{{ $i }}.selected" class="mt-2 rounded border-gray-300 text-primary-600">
                                <div class="min-w-0 flex-1 space-y-2">
                                    @if ($group === 'faq_updates')
                                        <p class="text-xs text-gray-500">Current: {{ $row['old'] }}</p>
                                    @elseif ($group === 'spec_updates')
                                        <p class="text-xs text-gray-500">Current: {{ $row['old_key'] }}: {{ $row['old_value'] }}</p>
                                    @endif

                                    @if (str_contains($group, 'faq'))
                                        <input type="text" wire:model="ai_details.{{ $group }}.{{ $i }}.question" class="admin-input">
                                        <textarea wire:model="ai_details.{{ $group }}.{{ $i }}.answer" rows="2" class="admin-input"></textarea>
                                    @else
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="text" wire:model="ai_details.{{ $group }}.{{ $i }}.key" class="admin-input">
                                            <input type="text" wire:model="ai_details.{{ $group }}.{{ $i }}.value" class="admin-input">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach

            @if (collect($ai_details)->flatten(1)->isEmpty())
                <p class="text-sm text-gray-600">Nothing new to add or improve.</p>
            @endif

            <div class="flex gap-2">
                <button type="button" wire:click="applyAiDetails" class="admin-btn admin-btn-primary">Add selected</button>
                <button type="button" wire:click="discardAi" class="admin-btn text-gray-500">Discard</button>
            </div>
        </div>
    @endif
</div>
