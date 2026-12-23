import { Editor } from '@tiptap/core';
import { Fragment, Slice } from '@tiptap/pm/model';
import { StarterKit } from '@tiptap/starter-kit';
import { Heading } from '@tiptap/extension-heading';
import { Underline } from '@tiptap/extension-underline';
import { Link } from '@tiptap/extension-link';
import { Image } from '@tiptap/extension-image';
import { Table, TableRow, TableHeader, TableCell } from '@tiptap/extension-table';
import { TextAlign } from '@tiptap/extension-text-align';
import { TextStyle } from '@tiptap/extension-text-style';
import { Color } from '@tiptap/extension-color';
import { Highlight } from '@tiptap/extension-highlight';
import { Placeholder } from '@tiptap/extension-placeholder';

/**
 * Headings: the page title is already an <h1>, so pasted h1 becomes h2
 * and h5/h6 become h4. Only h2-h4 exist in the editor.
 */
const HeadingExt = Heading.extend({
    parseHTML() {
        return [1, 2, 3, 4, 5, 6].map((level) => ({
            tag: `h${level}`,
            attrs: { level: Math.min(Math.max(level, 2), 4) },
        }));
    },
}).configure({ levels: [2, 3, 4] });

/**
 * Clean clipboard HTML before ProseMirror parses it:
 *  - removes Word comments / <o:p> noise
 *  - converts Word "fake" list paragraphs (MsoListParagraph) into real <ul>/<ol>
 *    (nested levels are flattened to one level)
 */
const cleanPastedHtml = (html) => {
    html = html.replace(/<!--[\s\S]*?-->/g, '').replace(/<\/?o:p[^>]*>/gi, '');

    if (!/mso-list|MsoListParagraph/i.test(html)) {
        return html;
    }

    const doc = new DOMParser().parseFromString(html, 'text/html');
    const paragraphs = doc.body.querySelectorAll(
        'p[style*="mso-list"], p.MsoListParagraph, p.MsoListParagraphCxSpFirst, p.MsoListParagraphCxSpMiddle, p.MsoListParagraphCxSpLast'
    );

    let list = null;

    paragraphs.forEach((p) => {
        const marker = p.querySelector('span[style*="mso-list:Ignore"]');
        const ordered = marker ? /^\s*(\d+|[a-z]|[ivx]+)[.)]/i.test(marker.textContent) : false;
        marker?.remove();

        const tag = ordered ? 'OL' : 'UL';

        if (!list || list.tagName !== tag || p.previousElementSibling !== list) {
            list = doc.createElement(tag);
            p.before(list);
        }

        const li = doc.createElement('li');
        li.innerHTML = p.innerHTML;
        list.appendChild(li);
        p.remove();
    });

    return doc.body.innerHTML;
};

/**
 * Normalise HTML saved by the old Quill editor so it loads correctly:
 * bullet lists (<ol><li data-list="bullet">), alignment classes, empty lines.
 */
const normalizeStoredHtml = (html) => {
    if (!html) return '';

    const doc = new DOMParser().parseFromString(html, 'text/html');

    doc.querySelectorAll('.ql-ui').forEach((el) => el.remove());

    doc.querySelectorAll('ol').forEach((ol) => {
        const first = ol.querySelector(':scope > li');
        if (first && first.getAttribute('data-list') === 'bullet') {
            const ul = doc.createElement('ul');
            ul.innerHTML = ol.innerHTML;
            ol.replaceWith(ul);
        }
    });

    doc.querySelectorAll('[class*="ql-align-"]').forEach((el) => {
        const match = el.className.match(/ql-align-(center|right|justify)/);
        if (match) el.style.textAlign = match[1];
    });

    doc.querySelectorAll('p').forEach((p) => {
        if (p.innerHTML === '<br>') p.innerHTML = '';
    });

    return doc.body.innerHTML;
};

/** Empty editor => '' (so "required"/fallback logic works). Empty paragraphs keep their height. */
const serialize = (editor) => {
    if (editor.isEmpty) return '';
    return editor.getHTML().replace(/<p([^>]*)><\/p>/g, '<p$1><br></p>');
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tiptapEditor', (config) => {
        // Kept outside Alpine's reactive proxy on purpose: proxying the editor breaks transactions.
        let editor = null;
        let contentListener = null;

        return {
            updatedAt: 0,
            showSource: false,
            source: '',
            uploading: 0,
            error: '',

            init() {
                const extensions = [
                    StarterKit.configure({
                        heading: false,
                        code: false,
                        codeBlock: false,
                        link: false,       // v3 bundles Link; we configure our own below
                        underline: false,  // v3 bundles Underline; we add our own below
                    }),
                    HeadingExt,
                    Underline,
                    Link.configure({
                        openOnClick: false,
                        autolink: true,
                        linkOnPaste: true,
                        HTMLAttributes: { rel: 'noopener noreferrer', target: '_blank' },
                    }),
                    TextStyle,
                    Color,
                    Highlight.configure({ multicolor: true }),
                    TextAlign.configure({ types: ['heading', 'paragraph'] }),
                    Placeholder.configure({ placeholder: config.placeholder || '' }),
                ];

                if (config.images) {
                    extensions.push(Image.configure({ inline: false, allowBase64: false }));
                }

                if (config.tables) {
                    extensions.push(Table.configure({ resizable: false }), TableRow, TableHeader, TableCell);
                }

                editor = new Editor({
                    element: this.$refs.editorEl,
                    extensions,
                    content: normalizeStoredHtml(config.initial),
                    editorProps: {
                        attributes: {
                            class: 'rte-content',
                            style: `min-height:${config.minHeight || 160}px`,
                        },

                        transformPastedHTML: cleanPastedHtml,

                        // Plain-text paste: blank line = new paragraph, single newline = line break.
                        clipboardTextParser: (text, $context) => {
                            const schema = $context.parent.type.schema;
                            const blocks = text.replace(/\r\n?/g, '\n').split(/\n{2,}/);

                            const paragraphs = blocks.map((block) => {
                                const content = [];
                                block.split('\n').forEach((line, i) => {
                                    if (i > 0) content.push(schema.nodes.hardBreak.create());
                                    if (line !== '') content.push(schema.text(line));
                                });
                                return schema.nodes.paragraph.create(null, content);
                            });

                            return new Slice(Fragment.from(paragraphs), 1, 1);
                        },

                        // Screenshot / image-only paste => upload it.
                        handlePaste: (view, event) => {
                            if (!config.images) return false;

                            const data = event.clipboardData;
                            if (!data) return false;

                            const files = Array.from(data.files || []).filter((f) => f.type.startsWith('image/'));
                            if (!files.length || data.getData('text/html') || data.getData('text/plain')) {
                                return false;
                            }

                            event.preventDefault();
                            this.insertImages(files);
                            return true;
                        },

                        handleDrop: (view, event, _slice, moved) => {
                            if (moved || !config.images) return false;

                            const files = Array.from(event.dataTransfer?.files || []).filter((f) =>
                                f.type.startsWith('image/')
                            );
                            if (!files.length) return false;

                            event.preventDefault();
                            const coords = view.posAtCoords({ left: event.clientX, top: event.clientY });
                            this.insertImages(files, coords ? coords.pos : null);
                            return true;
                        },
                    },

                    // Third argument false = update client state only, no network request.
                    // The value is sent to the server together with the next action (Save).
                    onUpdate: ({ editor }) => {
                        this.$wire.set(config.model, serialize(editor), false);
                    },

                    onTransaction: () => {
                        this.updatedAt = Date.now();
                    },
                });

                // Lets the server replace the content (e.g. AI writer). The server already holds the value.
                contentListener = (event) => {
                    if (event.detail?.model !== config.model || !editor) return;

                    editor.commands.setContent(normalizeStoredHtml(event.detail.html), { emitUpdate: false });
                    this.source = serialize(editor);
                };
                window.addEventListener('rte-set-content', contentListener);
            },

            destroy() {
                window.removeEventListener('rte-set-content', contentListener);
                editor?.destroy();
                editor = null;
            },

            // ── Toolbar helpers ──────────────────────────────────────────────

            chain() {
                return editor.chain().focus();
            },

            isActive(...args) {
                this.updatedAt; // reactive dependency
                return editor ? editor.isActive(...args) : false;
            },

            canDo(command) {
                this.updatedAt;
                return editor ? editor.can()[command]() : false;
            },

            currentBlock() {
                this.updatedAt;
                if (!editor) return 'p';
                for (const level of [2, 3, 4]) {
                    if (editor.isActive('heading', { level })) return String(level);
                }
                return 'p';
            },

            setBlock(value) {
                const chain = editor.chain().focus();
                if (value === 'p') {
                    chain.setParagraph().run();
                } else {
                    chain.setHeading({ level: Number(value) }).run();
                }
            },

            currentColor() {
                this.updatedAt;
                const color = editor?.getAttributes('textStyle').color || '';
                return /^#[0-9a-f]{6}$/i.test(color) ? color : '#000000';
            },

            currentHighlight() {
                this.updatedAt;
                const color = editor?.getAttributes('highlight').color || '';
                return /^#[0-9a-f]{6}$/i.test(color) ? color : '#fde047';
            },

            setLink() {
                const previous = editor.getAttributes('link').href || '';
                let url = window.prompt('Link URL (leave empty to remove the link)', previous);

                if (url === null) return;
                url = url.trim();

                if (url === '') {
                    editor.chain().focus().extendMarkRange('link').unsetLink().run();
                    return;
                }

                if (/^\s*(javascript|data|vbscript):/i.test(url)) {
                    this.error = 'That link type is not allowed.';
                    return;
                }

                if (!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) {
                    url = 'https://' + url;
                }

                editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
            },

            clearFormatting() {
                editor.chain().focus().clearNodes().unsetAllMarks().run();
            },

            // ── Images ───────────────────────────────────────────────────────

            addImageUrl() {
                const url = (window.prompt('Image URL (https://…)') || '').trim();
                if (url === '') return;

                if (!/^(https?:\/\/|\/)/i.test(url)) {
                    this.error = 'Image URL must start with https:// or /.';
                    return;
                }

                const alt = (window.prompt('Alt text (describe the image, good for SEO)') || '').trim();
                editor.chain().focus().setImage({ src: url, alt }).run();
            },

            pickImages(event) {
                const files = Array.from(event.target.files || []).filter((f) => f.type.startsWith('image/'));
                event.target.value = '';
                if (files.length) this.insertImages(files);
            },

            async uploadImage(file) {
                if (!config.uploadUrl) {
                    throw new Error('Image upload is not configured.');
                }
                if (file.size > 5 * 1024 * 1024) {
                    throw new Error('Image must be 5 MB or smaller.');
                }

                const body = new FormData();
                body.append('image', file);

                const response = await fetch(config.uploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': config.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    body,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.url) {
                    throw new Error(data?.errors?.image?.[0] || data?.message || 'Image upload failed.');
                }

                return data.url;
            },

            async insertImages(files, pos = null) {
                this.error = '';

                for (const file of files) {
                    this.uploading++;
                    try {
                        const url = await this.uploadImage(file);

                        if (pos !== null) {
                            editor.chain().focus().insertContentAt(pos, { type: 'image', attrs: { src: url } }).run();
                            pos = null;
                        } else {
                            editor.chain().focus().setImage({ src: url, alt: '' }).run();
                        }
                    } catch (e) {
                        this.error = e.message || 'Image upload failed.';
                    } finally {
                        this.uploading--;
                    }
                }
            },

            // ── HTML source view ─────────────────────────────────────────────

            toggleSource() {
                this.showSource = !this.showSource;
                if (this.showSource) {
                    this.source = serialize(editor);
                }
            },

            applySource() {
                // Goes through the schema, so unsupported/unsafe markup is stripped.
                editor.commands.setContent(normalizeStoredHtml(this.source), true);
            },
        };
    });
});
