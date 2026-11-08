<script setup>
import { watch, onBeforeUnmount } from 'vue';
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    minHeight: { type: Number, default: 140 },
    headings: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const editor = useEditor({
    content: props.modelValue || '',
    extensions: [
        StarterKit.configure({
            heading: props.headings ? { levels: [2, 3] } : false,
            codeBlock: false,
            code: false,
            blockquote: false,
            horizontalRule: false,
        }),
        Underline,
        Link.configure({
            openOnClick: false,
            autolink: false,
            HTMLAttributes: { rel: 'noopener noreferrer', target: '_blank' },
        }),
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    onUpdate: ({ editor: ed }) => {
        emit('update:modelValue', ed.isEmpty ? '' : ed.getHTML());
    },
});

// Keep the editor in sync if the parent replaces the value from outside.
watch(
    () => props.modelValue,
    (value) => {
        const ed = editor.value;
        if (! ed) return;

        const current = ed.isEmpty ? '' : ed.getHTML();
        if ((value || '') !== current) {
            ed.commands.setContent(value || '', false);
        }
    }
);

onBeforeUnmount(() => editor.value?.destroy());

function setLink() {
    const ed = editor.value;
    if (! ed) return;

    const previous = ed.getAttributes('link').href || '';
    const input = window.prompt('Link URL (leave empty to remove the link)', previous);

    if (input === null) return;

    let url = input.trim();

    if (url === '') {
        ed.chain().focus().extendMarkRange('link').unsetLink().run();
        return;
    }

    // Only allow safe schemes; anything else is treated as a web address.
    if (! /^(https?:|mailto:|tel:|\/|#)/i.test(url)) {
        url = 'https://' + url;
    }

    ed.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
}

const buttons = [
    { id: 'bold', label: 'B', title: 'Bold', cls: 'font-bold', active: (e) => e.isActive('bold'), run: (e) => e.chain().focus().toggleBold().run() },
    { id: 'italic', label: 'I', title: 'Italic', cls: 'italic', active: (e) => e.isActive('italic'), run: (e) => e.chain().focus().toggleItalic().run() },
    { id: 'underline', label: 'U', title: 'Underline', cls: 'underline', active: (e) => e.isActive('underline'), run: (e) => e.chain().focus().toggleUnderline().run() },
    ...(props.headings
        ? [
            { id: 'h2', label: 'H2', title: 'Heading 2', cls: 'font-semibold', active: (e) => e.isActive('heading', { level: 2 }), run: (e) => e.chain().focus().toggleHeading({ level: 2 }).run() },
            { id: 'h3', label: 'H3', title: 'Heading 3', cls: 'font-semibold', active: (e) => e.isActive('heading', { level: 3 }), run: (e) => e.chain().focus().toggleHeading({ level: 3 }).run() },
        ]
        : []),
    { id: 'ul', label: '• List', title: 'Bullet list', cls: '', active: (e) => e.isActive('bulletList'), run: (e) => e.chain().focus().toggleBulletList().run() },
    { id: 'ol', label: '1. List', title: 'Numbered list', cls: '', active: (e) => e.isActive('orderedList'), run: (e) => e.chain().focus().toggleOrderedList().run() },
    { id: 'link', label: 'Link', title: 'Add or edit link', cls: '', active: (e) => e.isActive('link'), run: () => setLink() },
    { id: 'clear', label: 'Clear', title: 'Clear formatting', cls: 'text-gray-500', active: () => false, run: (e) => e.chain().focus().unsetAllMarks().clearNodes().run() },
];
</script>

<template>
    <div
        class="overflow-hidden rounded-lg border bg-white transition focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500"
        :class="invalid ? 'border-red-400' : 'border-gray-300'"
    >
        <div v-if="editor" class="flex flex-wrap items-center gap-0.5 border-b border-gray-200 bg-gray-50 px-1.5 py-1">
            <button
                v-for="b in buttons"
                :key="b.id"
                type="button"
                :title="b.title"
                class="rounded px-2 py-1 text-xs transition hover:bg-gray-200"
                :class="[b.cls, b.active(editor) ? 'bg-primary-50 text-primary-700' : 'text-gray-700']"
                @click="b.run(editor)"
            >{{ b.label }}</button>
        </div>

        <EditorContent :editor="editor" class="rte" :style="{ '--rte-min-height': minHeight + 'px' }" />
    </div>
</template>

<style scoped>
.rte :deep(.ProseMirror) {
    min-height: var(--rte-min-height, 140px);
    padding: 0.625rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.5;
    color: #111827;
    outline: none;
}
.rte :deep(.ProseMirror p) { margin: 0 0 0.5rem; }
.rte :deep(.ProseMirror ul) { list-style: disc; padding-left: 1.25rem; margin: 0 0 0.5rem; }
.rte :deep(.ProseMirror ol) { list-style: decimal; padding-left: 1.25rem; margin: 0 0 0.5rem; }
.rte :deep(.ProseMirror h2) { font-size: 1.125rem; font-weight: 600; margin: 0.75rem 0 0.375rem; }
.rte :deep(.ProseMirror h3) { font-size: 1rem; font-weight: 600; margin: 0.625rem 0 0.375rem; }
.rte :deep(.ProseMirror a) { color: #2563eb; text-decoration: underline; }
.rte :deep(.ProseMirror p.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    color: #9ca3af;
    pointer-events: none;
}
</style>
