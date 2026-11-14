@props([
    'model',
    'value'       => '',
    'label'       => null,
    'placeholder' => '',
    'minHeight'   => 160,
    'simple'      => false,
    'uploadUrl'   => null,
])

@php
    $uploadUrl = $uploadUrl
        ?? (\Illuminate\Support\Facades\Route::has('admin.editor.upload-image')
            ? route('admin.editor.upload-image')
            : null);
@endphp

@once
    <style>
        .rte { border: 1px solid #d1d5db; border-radius: .5rem; background: #fff; overflow: hidden; }
        .rte:focus-within { border-color: #6b7280; }

        .rte-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 6px; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
        .rte-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; flex: 1 1 auto; }
        .rte-tablebar { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 4px 6px; border-bottom: 1px solid #e5e7eb; background: #eef2ff; }

        .rte-btn { position: relative; display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 28px; padding: 0 6px; border: 0; border-radius: 6px; background: transparent; color: #374151; font-size: 12px; font-weight: 600; line-height: 1; cursor: pointer; }
        .rte-btn:hover { background: #e5e7eb; }
        .rte-btn.is-active { background: #111827; color: #fff; }
        .rte-btn:disabled { opacity: .4; cursor: not-allowed; }
        .rte-btn svg { width: 16px; height: 16px; }
        .rte-sep { width: 1px; height: 18px; margin: 0 4px; background: #d1d5db; }
        .rte-select { height: 28px; padding: 0 6px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; font-size: 12px; }
        .rte-color { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }

        .rte-status { padding: 6px 12px; font-size: 12px; color: #4b5563; background: #f3f4f6; }
        .rte-error { padding: 6px 12px; font-size: 12px; color: #b91c1c; background: #fef2f2; }
        .rte-source { display: block; width: 100%; padding: 12px 14px; border: 0; outline: none; resize: vertical; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; line-height: 1.5; }

        .rte-content { padding: 12px 14px; outline: none; font-size: 14px; line-height: 1.6; color: #111827; word-break: break-word; }
        .rte-content > * + * { margin-top: .6em; }
        .rte-content h2 { font-size: 1.4em; font-weight: 700; line-height: 1.3; }
        .rte-content h3 { font-size: 1.2em; font-weight: 600; line-height: 1.3; }
        .rte-content h4 { font-size: 1.05em; font-weight: 600; line-height: 1.3; }
        .rte-content ul { list-style: disc; padding-left: 1.4em; }
        .rte-content ol { list-style: decimal; padding-left: 1.4em; }
        .rte-content li > p { margin: 0; }
        .rte-content blockquote { border-left: 3px solid #d1d5db; padding-left: 12px; color: #4b5563; }
        .rte-content a { color: #2563eb; text-decoration: underline; }
        .rte-content hr { border: 0; border-top: 1px solid #d1d5db; margin: 1em 0; }
        .rte-content mark { padding: 0 2px; border-radius: 2px; }
        .rte-content img { display: block; max-width: 100%; height: auto; border-radius: 4px; }
        .rte-content img.ProseMirror-selectednode { outline: 2px solid #6366f1; }
        .rte-content table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .rte-content th, .rte-content td { position: relative; border: 1px solid #d1d5db; padding: 6px 8px; vertical-align: top; }
        .rte-content th { background: #f3f4f6; font-weight: 600; text-align: left; }
        .rte-content .selectedCell::after { content: ''; position: absolute; inset: 0; background: rgba(59, 130, 246, .15); pointer-events: none; }
        .rte-content p.is-editor-empty:first-child::before { content: attr(data-placeholder); float: left; height: 0; color: #9ca3af; pointer-events: none; }
    </style>
@endonce

<div {{ $attributes->merge(['class' => 'relative isolate']) }}>
    @if ($label)
        <label class="admin-label">{{ $label }}</label>
    @endif

    <div wire:ignore
         class="rte"
         x-data="tiptapEditor({
            model: @js($model),
            initial: @js($value ?? ''),
            placeholder: @js($placeholder),
            minHeight: @js((int) $minHeight),
            uploadUrl: @js($uploadUrl),
            csrf: @js(csrf_token()),
            images: @js(! $simple),
            tables: @js(! $simple),
         })">

        {{-- Toolbar --}}
        <div class="rte-toolbar">
            <div class="rte-tools" x-show="!showSource">
                <button type="button" class="rte-btn" title="Undo" @click="chain().undo().run()" :disabled="!canDo('undo')">↶</button>
                <button type="button" class="rte-btn" title="Redo" @click="chain().redo().run()" :disabled="!canDo('redo')">↷</button>

                <span class="rte-sep"></span>

                <select class="rte-select" title="Text style" :value="currentBlock()" @change="setBlock($event.target.value)">
                    <option value="p">Paragraph</option>
                    <option value="2">Heading 2</option>
                    <option value="3">Heading 3</option>
                    <option value="4">Heading 4</option>
                </select>

                <span class="rte-sep"></span>

                <button type="button" class="rte-btn" title="Bold (Ctrl+B)" :class="{ 'is-active': isActive('bold') }" @click="chain().toggleBold().run()"><strong>B</strong></button>
                <button type="button" class="rte-btn" title="Italic (Ctrl+I)" :class="{ 'is-active': isActive('italic') }" @click="chain().toggleItalic().run()"><em>I</em></button>
                <button type="button" class="rte-btn" title="Underline (Ctrl+U)" :class="{ 'is-active': isActive('underline') }" @click="chain().toggleUnderline().run()"><span style="text-decoration:underline">U</span></button>
                <button type="button" class="rte-btn" title="Strikethrough" :class="{ 'is-active': isActive('strike') }" @click="chain().toggleStrike().run()"><span style="text-decoration:line-through">S</span></button>

                <label class="rte-btn" title="Text color">
                    <span :style="'border-bottom:3px solid ' + currentColor()">A</span>
                    <input type="color" class="rte-color" :value="currentColor()" @change="chain().setColor($event.target.value).run()">
                </label>
                <button type="button" class="rte-btn" title="Remove text color" @click="chain().unsetColor().run()">✕A</button>

                <label class="rte-btn" title="Highlight color">
                    <span :style="'background:' + currentHighlight() + ';padding:0 3px;border-radius:2px'">H</span>
                    <input type="color" class="rte-color" :value="currentHighlight()" @change="chain().setHighlight({ color: $event.target.value }).run()">
                </label>
                <button type="button" class="rte-btn" title="Remove highlight" @click="chain().unsetHighlight().run()">✕H</button>

                <span class="rte-sep"></span>

                <button type="button" class="rte-btn" title="Align left" :class="{ 'is-active': isActive({ textAlign: 'left' }) }" @click="chain().setTextAlign('left').run()">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 5h18M3 10h12M3 15h18M3 20h12"/></svg>
                </button>
                <button type="button" class="rte-btn" title="Align center" :class="{ 'is-active': isActive({ textAlign: 'center' }) }" @click="chain().setTextAlign('center').run()">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 5h18M6 10h12M3 15h18M6 20h12"/></svg>
                </button>
                <button type="button" class="rte-btn" title="Align right" :class="{ 'is-active': isActive({ textAlign: 'right' }) }" @click="chain().setTextAlign('right').run()">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 5h18M9 10h12M3 15h18M9 20h12"/></svg>
                </button>
                <button type="button" class="rte-btn" title="Justify" :class="{ 'is-active': isActive({ textAlign: 'justify' }) }" @click="chain().setTextAlign('justify').run()">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 5h18M3 10h18M3 15h18M3 20h18"/></svg>
                </button>

                <span class="rte-sep"></span>

                <button type="button" class="rte-btn" title="Bullet list" :class="{ 'is-active': isActive('bulletList') }" @click="chain().toggleBulletList().run()">• List</button>
                <button type="button" class="rte-btn" title="Numbered list" :class="{ 'is-active': isActive('orderedList') }" @click="chain().toggleOrderedList().run()">1. List</button>
                <button type="button" class="rte-btn" title="Quote" :class="{ 'is-active': isActive('blockquote') }" @click="chain().toggleBlockquote().run()">❝</button>

                <span class="rte-sep"></span>

                <button type="button" class="rte-btn" title="Insert / edit link" :class="{ 'is-active': isActive('link') }" @click="setLink()">Link</button>

                @unless ($simple)
                    <button type="button" class="rte-btn" title="Upload image" @click="$refs.imageInput.click()">Image</button>
                    <button type="button" class="rte-btn" title="Insert image from URL" @click="addImageUrl()">Img URL</button>
                    <button type="button" class="rte-btn" title="Insert table" @click="chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()">Table</button>
                    <button type="button" class="rte-btn" title="Horizontal line" @click="chain().setHorizontalRule().run()">―</button>
                @endunless

                <span class="rte-sep"></span>

                <button type="button" class="rte-btn" title="Clear formatting" @click="clearFormatting()">Tx</button>
            </div>

            @unless ($simple)
                <button type="button" class="rte-btn ml-auto" style="margin-left:auto" title="Edit HTML source"
                        :class="{ 'is-active': showSource }" @click="toggleSource()">&lt;/&gt;</button>
            @endunless
        </div>

        {{-- Table controls (only while the cursor is inside a table) --}}
        @unless ($simple)
            <div class="rte-tablebar" x-show="isActive('table') && !showSource" style="display:none">
                <button type="button" class="rte-btn" @click="chain().addRowBefore().run()">+ Row above</button>
                <button type="button" class="rte-btn" @click="chain().addRowAfter().run()">+ Row below</button>
                <button type="button" class="rte-btn" @click="chain().deleteRow().run()">− Row</button>
                <span class="rte-sep"></span>
                <button type="button" class="rte-btn" @click="chain().addColumnBefore().run()">+ Col left</button>
                <button type="button" class="rte-btn" @click="chain().addColumnAfter().run()">+ Col right</button>
                <button type="button" class="rte-btn" @click="chain().deleteColumn().run()">− Col</button>
                <span class="rte-sep"></span>
                <button type="button" class="rte-btn" @click="chain().mergeOrSplit().run()">Merge / Split</button>
                <button type="button" class="rte-btn" @click="chain().toggleHeaderRow().run()">Header row</button>
                <button type="button" class="rte-btn" style="color:#b91c1c" @click="chain().deleteTable().run()">Delete table</button>
            </div>
        @endunless

        <div x-show="uploading > 0" class="rte-status" style="display:none">Uploading image…</div>
        <div x-show="error" class="rte-error" style="display:none" x-text="error"></div>

        {{-- Editor surface --}}
        <div x-ref="editorEl" x-show="!showSource"></div>

        @unless ($simple)
            <textarea x-show="showSource" x-model="source" class="rte-source" style="display:none"
                      :style="'min-height:{{ (int) $minHeight }}px'"
                      @input.debounce.400ms="applySource()"
                      spellcheck="false"></textarea>

            <input type="file" x-ref="imageInput" accept="image/*" multiple style="display:none" @change="pickImages($event)">
        @endunless
    </div>
</div>
