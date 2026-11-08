<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import axios from 'axios';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import RichTextEditor from '../components/RichTextEditor.vue';
import VariantDialog from '../components/VariantDialog.vue';

const props = defineProps({
    state: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    faqLibrary: { type: Array, default: () => [] },
    images: { type: Array, default: () => [] },
    urls: { type: Object, required: true },
    isEdit: { type: Boolean, default: false },
    productId: { type: Number, default: null },
});

const toast = useToast();

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const MAX_IMAGES = 20;
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

// ── Form state ───────────────────────────────────────────────────────
const clone = (v) => JSON.parse(JSON.stringify(v));

let keySeq = 0;
const nextKey = () => 'v' + ++keySeq;

const initial = clone(props.state);
initial.variants = (initial.variants || []).map((v) => ({ ...v, _key: nextKey() }));

const form = reactive(initial);
const initialJson = JSON.stringify(form);

const saving = ref(false);
const errors = ref({});

const err = (key) => errors.value[key];
const errorCount = computed(() => Object.keys(errors.value).length);

const variantErrors = computed(() =>
    Object.entries(errors.value)
        .filter(([key]) => key.startsWith('variants'))
        .map(([key, message]) => {
            const match = key.match(/^variants\.(\d+)\./);
            return match ? `Variant ${Number(match[1]) + 1}: ${message}` : message;
        })
);

// ── Slug ─────────────────────────────────────────────────────────────
function slugify(value) {
    return String(value || '')
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

// New products follow the name until the slug is edited by hand.
// Existing products never change their slug automatically (it is a public URL).
let slugTouched = props.isEdit;

watch(
    () => form.name,
    (name) => {
        if (! slugTouched) form.slug = slugify(name);
    }
);

// ── Options ──────────────────────────────────────────────────────────
const statusOptions = [
    { label: 'Draft', value: 'draft' },
    { label: 'Published', value: 'published' },
    { label: 'Archived', value: 'archived' },
];

const categoryOptions = computed(() =>
    props.categories.map((c) => ({ label: (c.depth ? '— ' : '') + c.name, value: c.id }))
);

const secondaryCategories = computed(() => props.categories.filter((c) => c.id !== form.category_id));

watch(
    () => form.category_id,
    (id) => {
        form.category_ids = form.category_ids.filter((x) => x !== id);
    }
);

function toggleSecondary(id) {
    const index = form.category_ids.indexOf(id);

    if (index !== -1) {
        form.category_ids.splice(index, 1);
        return;
    }

    // No primary yet: the first category ticked becomes the primary one.
    if (! form.category_id) {
        form.category_id = id;
        return;
    }

    form.category_ids.push(id);
}

// ── Tags ─────────────────────────────────────────────────────────────
const tagInput = ref('');

function commitTags(parts) {
    parts
        .map((t) => t.trim())
        .filter(Boolean)
        .forEach((t) => {
            if (! form.tags.includes(t)) form.tags.push(t);
        });
}

watch(tagInput, (value) => {
    if (! value.includes(',')) return;

    const parts = value.split(',');
    const remainder = value.endsWith(',') ? '' : parts.pop();

    commitTags(parts);
    tagInput.value = remainder;
});

function onTagKeydown(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        commitTags([tagInput.value]);
        tagInput.value = '';
    } else if (e.key === 'Backspace' && ! tagInput.value && form.tags.length) {
        form.tags.pop();
    }
}

function onTagBlur() {
    commitTags([tagInput.value]);
    tagInput.value = '';
}

// ── Specs & FAQs ─────────────────────────────────────────────────────
const faqPick = ref(null);

const faqLibraryOptions = computed(() =>
    props.faqLibrary.map((f) => ({ label: f.question, value: f.id }))
);

function importFaq() {
    const item = props.faqLibrary.find((f) => f.id === faqPick.value);
    if (! item) return;

    form.faqs.push({ question: item.question, answer: item.answer, faq_library_id: item.id });
    faqPick.value = null;
}

// ── Gallery ──────────────────────────────────────────────────────────
const fileInput = ref(null);
const existing = ref(props.images.map((i) => ({ ...i })));
const added = ref([]); // { uid, file, preview }
const deletedIds = ref([]);
let uidSeq = 0;

const initialPrimary = (() => {
    const p = props.images.find((i) => i.is_primary) || props.images[0];
    return p ? `existing:${p.id}` : null;
})();

const primaryRef = ref(initialPrimary);

const allImages = computed(() => [
    ...existing.value.map((i) => ({ ref: `existing:${i.id}`, kind: 'existing', url: i.url, thumb: i.thumb || i.url })),
    ...added.value.map((a) => ({ ref: `new:${a.uid}`, kind: 'new', url: a.preview, thumb: a.preview })),
]);

function ensurePrimary() {
    const refs = allImages.value.map((i) => i.ref);
    if (! refs.includes(primaryRef.value)) {
        primaryRef.value = refs[0] ?? null;
    }
}

function warn(detail) {
    toast.add({ severity: 'warn', summary: 'Image skipped', detail, life: 4000 });
}

function onFiles(e) {
    const files = Array.from(e.target.files || []);
    e.target.value = '';

    for (const file of files) {
        if (! ALLOWED_TYPES.includes(file.type)) {
            warn(`${file.name} must be a JPG, PNG, WEBP or GIF.`);
            continue;
        }
        if (file.size > MAX_IMAGE_BYTES) {
            warn(`${file.name} is larger than 5 MB.`);
            continue;
        }
        if (allImages.value.length >= MAX_IMAGES) {
            warn(`You can add up to ${MAX_IMAGES} images.`);
            break;
        }

        added.value.push({ uid: ++uidSeq, file, preview: URL.createObjectURL(file) });
    }

    ensurePrimary();
}

function removeImage(img) {
    const id = Number(img.ref.split(':')[1]);

    if (img.kind === 'existing') {
        deletedIds.value.push(id);
        existing.value = existing.value.filter((i) => i.id !== id);
    } else {
        const item = added.value.find((a) => a.uid === id);
        if (item) URL.revokeObjectURL(item.preview);
        added.value = added.value.filter((a) => a.uid !== id);
    }

    form.variants.forEach((v) => {
        if (v.image_ref === img.ref) v.image_ref = null;
    });

    ensurePrimary();
}

function imageThumb(ref) {
    return allImages.value.find((i) => i.ref === ref)?.thumb ?? null;
}

/** Convert an in-form ref (new:UID) to the server ref (new:INDEX in the upload list). */
function toServerRef(ref) {
    if (! ref) return null;
    if (ref.startsWith('existing:')) return ref;

    const uid = Number(ref.split(':')[1]);
    const index = added.value.findIndex((a) => a.uid === uid);

    return index >= 0 ? `new:${index}` : null;
}

// ── Variants ─────────────────────────────────────────────────────────
const variantDialog = reactive({ visible: false, variant: null });

const dialogOthers = computed(() =>
    form.variants.filter((v) => v._key !== variantDialog.variant?._key)
);

function openVariant(variant = null) {
    variantDialog.variant = variant;
    variantDialog.visible = true;
}

function onVariantSave(saved) {
    if (saved._key) {
        const index = form.variants.findIndex((v) => v._key === saved._key);
        if (index !== -1) {
            form.variants[index] = saved;
            return;
        }
    }

    form.variants.push({ ...saved, _key: nextKey() });
}

function onReorder(event) {
    form.variants = event.value;
}

function removeVariant(variant) {
    form.variants = form.variants.filter((v) => v._key !== variant._key);
}

function finalPrice(variant) {
    if (variant.price_override !== null && variant.price_override !== '') {
        return Number(variant.price_override);
    }

    return Number(form.base_price || 0) + Number(variant.price_adjustment || 0);
}

// ── Display helpers ──────────────────────────────────────────────────
const numberFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function money(n) {
    return '৳' + numberFormat.format(Number(n || 0)).replace(/\.00$/, '');
}

function signedMoney(n) {
    const value = Number(n || 0);
    return (value >= 0 ? '+' : '−') + money(Math.abs(value));
}

const stockBadge = computed(() => {
    if (! form.track_stock) return { text: 'Not tracked', cls: 'bg-blue-50 text-blue-700' };
    if (Number(form.stock_quantity) <= 0) return { text: 'Out of stock', cls: 'bg-red-50 text-red-700' };
    if (Number(form.stock_quantity) <= Number(form.low_stock_threshold)) return { text: 'Low stock', cls: 'bg-amber-50 text-amber-700' };

    return { text: 'In stock', cls: 'bg-green-50 text-green-700' };
});

const stockMeter = computed(() => {
    const qty = Number(form.stock_quantity) || 0;
    const threshold = Number(form.low_stock_threshold) || 0;

    return {
        pct: Math.min(100, (qty / Math.max(threshold * 2, 1)) * 100),
        cls: qty <= 0 ? 'bg-red-500' : qty <= threshold ? 'bg-amber-400' : 'bg-green-500',
    };
});

const flashState = computed(() => {
    if (! form.flash_starts_at || ! form.flash_ends_at) return null;

    const start = new Date(form.flash_starts_at).getTime();
    const end = new Date(form.flash_ends_at).getTime();
    const now = Date.now();

    if (Number.isNaN(start) || Number.isNaN(end)) return null;
    if (now < start) return { text: 'Scheduled', cls: 'bg-blue-50 text-blue-700', dot: 'bg-blue-400' };
    if (now > end) return { text: 'Expired', cls: 'bg-red-50 text-red-600', dot: 'bg-red-400' };

    return { text: 'Live now', cls: 'bg-green-50 text-green-700', dot: 'bg-green-500 animate-pulse' };
});

const flashSaving = computed(() => {
    const base = Number(form.base_price);
    const flash = Number(form.flash_price);

    if (! base || ! flash) return null;

    return { pct: Math.round(((base - flash) / base) * 100), amount: base - flash };
});

// ── Saving ───────────────────────────────────────────────────────────
function buildPayload() {
    return {
        name: form.name.trim(),
        slug: form.slug.trim(),
        status: form.status,
        category_id: form.category_id,
        category_ids: form.category_ids.filter((id) => id !== form.category_id),
        short_description: form.short_description || '',
        description: form.description || '',

        base_price: form.base_price,
        discount_price: form.discount_price,
        flash_price: form.flash_price,

        is_active: form.is_active,
        is_featured: form.is_featured,
        has_landing_page: form.has_landing_page,
        is_free_shipping: form.is_free_shipping,
        is_flash_sale: form.is_flash_sale,
        flash_starts_at: form.flash_starts_at || null,
        flash_ends_at: form.flash_ends_at || null,

        track_stock: form.track_stock,
        stock_quantity: form.stock_quantity ?? 0,
        low_stock_threshold: form.low_stock_threshold ?? 0,
        weight_grams: form.weight_grams,

        meta_title: form.meta_title || '',
        meta_description: form.meta_description || '',
        meta_keywords: form.meta_keywords || '',

        tags: form.tags,

        // Rows left completely empty are dropped instead of failing validation.
        specs: form.specs
            .filter((s) => s.key.trim() || s.value.trim())
            .map((s) => ({ key: s.key.trim(), value: s.value.trim() })),
        faqs: form.faqs
            .filter((f) => f.question.trim() || f.answer.trim())
            .map((f) => ({ question: f.question.trim(), answer: f.answer.trim(), faq_library_id: f.faq_library_id ?? null })),

        variants: form.variants.map((v) => ({
            id: v.id ?? null,
            sku: v.sku || '',
            variant_title: v.variant_title || '',
            attribute_name: v.attribute_name,
            attribute_value: v.attribute_value,
            price_adjustment: v.price_adjustment,
            price_override: v.price_override,
            image_ref: toServerRef(v.image_ref),
            track_stock: v.track_stock,
            stock_quantity: v.stock_quantity,
        })),

        delete_image_ids: deletedIds.value,
        primary_image: toServerRef(primaryRef.value),
    };
}

let allowLeave = false;

async function save() {
    if (saving.value) return;

    errors.value = {};
    saving.value = true;

    const body = new FormData();
    body.append('payload', JSON.stringify(buildPayload()));
    added.value.forEach((a) => body.append('new_images[]', a.file));

    try {
        const { data } = await axios.post(props.urls.save, body);

        allowLeave = true;
        window.location.href = data.redirect;
    } catch (e) {
        const status = e?.response?.status;

        if (status === 422) {
            const raw = e.response.data?.errors || {};
            errors.value = Object.fromEntries(
                Object.entries(raw).map(([key, messages]) => [key, Array.isArray(messages) ? messages[0] : messages])
            );

            toast.add({ severity: 'error', summary: 'Please check the form', detail: 'Some fields need your attention.', life: 5000 });

            await nextTick();
            document.querySelector('.p-invalid, .admin-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            let detail = e?.response?.data?.message || 'Something went wrong. Please try again.';
            if (status === 419 || status === 401) detail = 'Your session has expired. Please reload the page.';
            else if (status === 403) detail = 'You don’t have permission to do that.';
            else if (status === 413) detail = 'The upload is too large. Try fewer or smaller images.';

            toast.add({ severity: 'error', summary: 'Error', detail, life: 6000 });
        }
    } finally {
        saving.value = false;
    }
}

// ── Unsaved-changes guard ────────────────────────────────────────────
const dirty = computed(
    () =>
        JSON.stringify(form) !== initialJson ||
        added.value.length > 0 ||
        deletedIds.value.length > 0 ||
        primaryRef.value !== initialPrimary
);

function onBeforeUnload(e) {
    if (allowLeave || ! dirty.value) return;
    e.preventDefault();
    e.returnValue = '';
}

onMounted(() => window.addEventListener('beforeunload', onBeforeUnload));

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
    added.value.forEach((a) => URL.revokeObjectURL(a.preview));
});
</script>

<template>
    <div class="pb-24">
        <Toast position="top-right" />

        <div v-if="errors.payload" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errors.payload }}
        </div>
        <div v-else-if="errorCount" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please fix the {{ errorCount }} highlighted {{ errorCount === 1 ? 'problem' : 'problems' }}, then save again.
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <!-- ══ LEFT COLUMN ═════════════════════════════════════════ -->
            <div class="space-y-5 xl:col-span-2">
                <!-- Basic information -->
                <div class="admin-card">
                    <h2 class="admin-card-title mb-4">Basic information</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="admin-label">Product name</label>
                            <InputText v-model="form.name" fluid :invalid="!! err('name')" />
                            <small v-if="err('name')" class="admin-error block">{{ err('name') }}</small>
                        </div>

                        <div>
                            <label class="admin-label">Slug URL</label>
                            <InputText
                                v-model="form.slug"
                                class="font-mono"
                                fluid
                                :invalid="!! err('slug')"
                                @input="slugTouched = true"
                            />
                            <small v-if="err('slug')" class="admin-error block">{{ err('slug') }}</small>
                            <small v-else-if="isEdit" class="admin-hint block">Changing the slug changes the product’s public URL.</small>
                        </div>

                        <div>
                            <label class="admin-label">Short description</label>
                            <RichTextEditor
                                v-model="form.short_description"
                                placeholder="Short teaser shown on product cards…"
                                :min-height="110"
                                :invalid="!! err('short_description')"
                            />
                            <small v-if="err('short_description')" class="admin-error block">{{ err('short_description') }}</small>
                        </div>

                        <div>
                            <label class="admin-label">Full description</label>
                            <RichTextEditor
                                v-model="form.description"
                                placeholder="Full product description…"
                                headings
                                :min-height="200"
                                :invalid="!! err('description')"
                            />
                            <small v-if="err('description')" class="admin-error block">{{ err('description') }}</small>
                        </div>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="admin-card">
                    <h2 class="admin-card-title mb-4">Pricing</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="admin-label">Base price</label>
                            <InputNumber v-model="form.base_price" :min="0" :max-fraction-digits="2" :use-grouping="false" prefix="৳ " fluid :invalid="!! err('base_price')" />
                            <small v-if="err('base_price')" class="admin-error block">{{ err('base_price') }}</small>
                        </div>
                        <div>
                            <label class="admin-label">Discount price</label>
                            <InputNumber v-model="form.discount_price" :min="0" :max-fraction-digits="2" :use-grouping="false" prefix="৳ " fluid :invalid="!! err('discount_price')" />
                            <small v-if="err('discount_price')" class="admin-error block">{{ err('discount_price') }}</small>
                        </div>
                        <div>
                            <label class="admin-label">Flash sale price <span class="font-normal text-gray-400">· optional</span></label>
                            <InputNumber v-model="form.flash_price" :min="0" :max-fraction-digits="2" :use-grouping="false" prefix="৳ " placeholder="Only during flash sale" fluid :invalid="!! err('flash_price')" />
                            <small v-if="err('flash_price')" class="admin-error block">{{ err('flash_price') }}</small>
                        </div>
                    </div>
                </div>

                <!-- Gallery -->
                <div class="admin-card">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="admin-card-title">Gallery</h2>
                            <p class="admin-card-sub">JPG, PNG, WEBP or GIF, up to 5 MB each. New images upload when you save.</p>
                        </div>
                        <Button label="Add images" icon="pi pi-plus" size="small" severity="secondary" outlined @click="fileInput.click()" />
                        <input
                            ref="fileInput"
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            class="hidden"
                            @change="onFiles"
                        />
                    </div>

                    <div v-if="allImages.length" class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
                        <div
                            v-for="img in allImages"
                            :key="img.ref"
                            class="group relative overflow-hidden rounded-lg border-2 transition"
                            :class="img.ref === primaryRef ? 'border-primary-500' : 'border-gray-200'"
                        >
                            <img :src="img.url" alt="" class="aspect-square w-full object-cover" />

                            <span v-if="img.ref === primaryRef" class="absolute left-1.5 top-1.5 rounded-md bg-primary-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Primary</span>
                            <span v-if="img.kind === 'new'" class="absolute right-1.5 top-1.5 rounded-md bg-gray-900/70 px-1.5 py-0.5 text-[10px] font-medium text-white">New</span>

                            <div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-black/50 p-2 opacity-0 transition focus-within:opacity-100 group-hover:opacity-100">
                                <button
                                    v-if="img.ref !== primaryRef"
                                    type="button"
                                    class="w-full rounded-md bg-white py-1 text-[11px] font-medium text-gray-900 transition hover:bg-primary-50 hover:text-primary-700"
                                    @click="primaryRef = img.ref"
                                >Set primary</button>
                                <button
                                    type="button"
                                    class="w-full rounded-md bg-red-500 py-1 text-[11px] font-medium text-white transition hover:bg-red-600"
                                    @click="removeImage(img)"
                                >Remove</button>
                            </div>
                        </div>
                    </div>

                    <div v-else class="flex h-28 items-center justify-center rounded-lg border border-dashed border-gray-300">
                        <p class="text-sm text-gray-400">No images yet. Click “Add images” to choose files.</p>
                    </div>

                    <small v-if="err('new_images') || err('primary_image')" class="admin-error block">{{ err('new_images') || err('primary_image') }}</small>
                    <template v-for="(message, key) in errors" :key="key">
                        <small v-if="key.startsWith('new_images.')" class="admin-error block">{{ message }}</small>
                    </template>
                </div>

                <!-- Variants -->
                <div class="admin-card">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="admin-card-title">Variants</h2>
                            <p class="admin-card-sub">Sizes, colors or weights. Drag the handle to set display order.</p>
                        </div>
                        <Button label="Add variant" icon="pi pi-plus" size="small" severity="secondary" outlined @click="openVariant()" />
                    </div>

                    <div v-if="variantErrors.length" class="mb-4 space-y-1 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                        <p v-for="(message, i) in variantErrors" :key="i">{{ message }}</p>
                    </div>

                    <DataTable
                        :value="form.variants"
                        data-key="_key"
                        size="small"
                        scrollable
                        table-style="min-width: 46rem"
                        @row-reorder="onReorder"
                    >
                        <template #empty>
                            <div class="py-6 text-center text-sm text-gray-400">No variants added yet.</div>
                        </template>

                        <Column row-reorder header-style="width: 2.5rem" />

                        <Column header="Image" header-style="width: 4rem">
                            <template #body="{ data }">
                                <img v-if="imageThumb(data.image_ref)" :src="imageThumb(data.image_ref)" alt="" class="h-9 w-9 rounded-lg border border-gray-200 object-cover" />
                                <span v-else class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-[10px] text-gray-300">—</span>
                            </template>
                        </Column>

                        <Column header="Title / SKU">
                            <template #body="{ data }">
                                <template v-if="data.variant_title">
                                    <span class="text-sm font-medium text-gray-900">{{ data.variant_title }}</span>
                                    <span class="block font-mono text-[11px] text-gray-400">{{ data.sku || 'Auto SKU' }}</span>
                                </template>
                                <span v-else class="font-mono text-sm text-gray-700">{{ data.sku || 'Auto SKU' }}</span>
                            </template>
                        </Column>

                        <Column header="Option">
                            <template #body="{ data }">
                                <span class="text-sm text-gray-500">{{ data.attribute_name }}:</span>
                                <span class="ml-1 text-sm font-medium text-gray-900">{{ data.attribute_value }}</span>
                            </template>
                        </Column>

                        <Column header="Price adj.">
                            <template #body="{ data }">
                                <span class="whitespace-nowrap text-sm" :class="Number(data.price_adjustment) < 0 ? 'text-green-600' : 'text-gray-600'">
                                    {{ signedMoney(data.price_adjustment) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Final price">
                            <template #body="{ data }">
                                <span class="whitespace-nowrap text-sm font-semibold text-gray-900">{{ money(finalPrice(data)) }}</span>
                                <span v-if="data.price_override !== null && data.price_override !== ''" class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Override</span>
                            </template>
                        </Column>

                        <Column header="Stock">
                            <template #body="{ data }">
                                <span v-if="! data.track_stock" class="text-xs font-medium text-blue-600">Not tracked</span>
                                <span v-else-if="Number(data.stock_quantity) <= 0" class="text-sm font-medium text-red-600">Out</span>
                                <span v-else-if="Number(data.stock_quantity) <= 5" class="text-sm font-medium text-amber-600">{{ data.stock_quantity }} ⚠</span>
                                <span v-else class="text-sm text-gray-700">{{ data.stock_quantity }}</span>
                            </template>
                        </Column>

                        <Column header="" header-style="width: 6rem" body-class="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1">
                                    <Button icon="pi pi-pencil" severity="secondary" text rounded size="small" aria-label="Edit variant" @click="openVariant(data)" />
                                    <Button icon="pi pi-trash" severity="danger" text rounded size="small" aria-label="Remove variant" @click="removeVariant(data)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <!-- Specifications -->
                <div class="admin-card">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="admin-card-title">Specifications</h2>
                        <Button label="Add spec" icon="pi pi-plus" size="small" severity="secondary" outlined @click="form.specs.push({ key: '', value: '' })" />
                    </div>

                    <p v-if="! form.specs.length" class="text-sm text-gray-400">No specifications yet.</p>

                    <div class="space-y-2">
                        <div v-for="(spec, i) in form.specs" :key="i" class="grid grid-cols-[1fr_1fr_auto] items-start gap-2">
                            <div>
                                <InputText v-model="spec.key" placeholder="Key (e.g. Brand)" fluid :invalid="!! err(`specs.${i}.key`)" />
                                <small v-if="err(`specs.${i}.key`)" class="admin-error block">{{ err(`specs.${i}.key`) }}</small>
                            </div>
                            <div>
                                <InputText v-model="spec.value" placeholder="Value (e.g. Apple)" fluid :invalid="!! err(`specs.${i}.value`)" />
                                <small v-if="err(`specs.${i}.value`)" class="admin-error block">{{ err(`specs.${i}.value`) }}</small>
                            </div>
                            <Button icon="pi pi-trash" severity="danger" text rounded size="small" aria-label="Remove spec" @click="form.specs.splice(i, 1)" />
                        </div>
                    </div>
                </div>

                <!-- FAQs -->
                <div class="admin-card">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="admin-card-title">Frequently asked questions</h2>
                            <p class="admin-card-sub">Answer common pre-purchase questions for this product.</p>
                        </div>
                        <Button label="Add FAQ" icon="pi pi-plus" size="small" severity="secondary" outlined @click="form.faqs.push({ question: '', answer: '', faq_library_id: null })" />
                    </div>

                    <div v-if="faqLibraryOptions.length" class="mb-4 flex gap-2">
                        <Select
                            v-model="faqPick"
                            :options="faqLibraryOptions"
                            option-label="label"
                            option-value="value"
                            placeholder="Import from FAQ library…"
                            filter
                            show-clear
                            class="min-w-0 flex-1"
                        />
                        <Button label="Import" severity="secondary" :disabled="! faqPick" @click="importFaq" />
                    </div>

                    <p v-if="! form.faqs.length" class="text-sm text-gray-400">No FAQs yet.</p>

                    <div class="space-y-3">
                        <div v-for="(faq, i) in form.faqs" :key="i" class="rounded-lg border border-gray-200 p-3">
                            <div class="flex items-start gap-2">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <InputText v-model="faq.question" placeholder="Question" fluid :invalid="!! err(`faqs.${i}.question`)" />
                                    <small v-if="err(`faqs.${i}.question`)" class="admin-error block">{{ err(`faqs.${i}.question`) }}</small>

                                    <Textarea v-model="faq.answer" rows="2" auto-resize placeholder="Answer" fluid :invalid="!! err(`faqs.${i}.answer`)" />
                                    <small v-if="err(`faqs.${i}.answer`)" class="admin-error block">{{ err(`faqs.${i}.answer`) }}</small>

                                    <span v-if="faq.faq_library_id" class="inline-block rounded bg-primary-50 px-1.5 py-0.5 text-[10px] font-medium text-primary-700">From library</span>
                                </div>
                                <Button icon="pi pi-trash" severity="danger" text rounded size="small" aria-label="Remove FAQ" @click="form.faqs.splice(i, 1)" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══ RIGHT COLUMN ════════════════════════════════════════ -->
            <div class="space-y-5 xl:col-span-1">
                <!-- Visibility -->
                <div class="admin-card">
                    <h2 class="admin-card-title mb-4">Visibility</h2>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-medium text-gray-700">Active</span>
                            <ToggleSwitch v-model="form.is_active" />
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-medium text-gray-700">Featured</span>
                            <ToggleSwitch v-model="form.is_featured" />
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-sm font-medium text-gray-700">Landing page</span>
                                <p class="truncate text-xs text-gray-400">/lp/{{ form.slug || 'slug' }}</p>
                            </div>
                            <ToggleSwitch v-model="form.has_landing_page" />
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-sm font-medium text-gray-700">Free shipping</span>
                                <p class="text-xs text-gray-400">Order ships free only if every cart item is eligible</p>
                            </div>
                            <ToggleSwitch v-model="form.is_free_shipping" />
                        </div>
                    </div>
                </div>

                <!-- Organization -->
                <div class="admin-card">
                    <h2 class="admin-card-title mb-4">Organization</h2>

                    <label class="admin-label">Status</label>
                    <Select v-model="form.status" :options="statusOptions" option-label="label" option-value="value" fluid class="mb-4" />
                    <small v-if="err('status')" class="admin-error block">{{ err('status') }}</small>

                    <label class="admin-label">Category <span class="text-red-500">*</span></label>
                    <Select
                        v-model="form.category_id"
                        :options="categoryOptions"
                        option-label="label"
                        option-value="value"
                        placeholder="Select primary category…"
                        filter
                        fluid
                        :invalid="!! err('category_id')"
                    />
                    <small v-if="err('category_id')" class="admin-error block">{{ err('category_id') }}</small>
                    <small v-else class="admin-hint block">Required — pick a top-level category or a sub-category.</small>

                    <p class="admin-label mt-4">Also show in <span class="font-normal text-gray-400">· optional</span></p>
                    <div class="mb-4 max-h-48 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 p-1">
                        <label
                            v-for="c in secondaryCategories"
                            :key="c.id"
                            class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 transition hover:bg-gray-50"
                            :class="c.depth ? 'pl-6' : ''"
                        >
                            <input
                                type="checkbox"
                                :checked="form.category_ids.includes(c.id)"
                                class="shrink-0 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                @change="toggleSecondary(c.id)"
                            />
                            <span class="break-words text-sm" :class="c.depth ? 'text-gray-600' : 'font-medium text-gray-800'">{{ c.name }}</span>
                        </label>
                    </div>

                    <label class="admin-label">Tags</label>
                    <div v-if="form.tags.length" class="mb-2 flex flex-wrap gap-1.5">
                        <span v-for="(tag, i) in form.tags" :key="tag" class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                            {{ tag }}
                            <button type="button" class="text-gray-400 hover:text-gray-700" :aria-label="`Remove tag ${tag}`" @click="form.tags.splice(i, 1)">×</button>
                        </span>
                    </div>
                    <InputText
                        v-model="tagInput"
                        placeholder="Type and press Enter or comma"
                        fluid
                        @keydown="onTagKeydown"
                        @blur="onTagBlur"
                    />
                </div>

                <!-- Stock -->
                <div class="admin-card">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <h2 class="admin-card-title">Stock</h2>
                            <span class="rounded-md px-2 py-0.5 text-[11px] font-medium" :class="stockBadge.cls">{{ stockBadge.text }}</span>
                        </div>
                        <ToggleSwitch v-model="form.track_stock" />
                    </div>

                    <p v-if="! form.track_stock" class="text-xs text-gray-400">Stock tracking is off — this product is always purchasable regardless of quantity.</p>

                    <div v-else class="space-y-4">
                        <div>
                            <label class="admin-label">Current stock quantity</label>
                            <InputNumber v-model="form.stock_quantity" :min="0" :max-fraction-digits="0" :use-grouping="false" fluid :invalid="!! err('stock_quantity')" />
                            <small v-if="err('stock_quantity')" class="admin-error block">{{ err('stock_quantity') }}</small>
                        </div>
                        <div>
                            <label class="admin-label">Low stock alert threshold <span class="font-normal text-gray-400">· alert when stock ≤ this</span></label>
                            <InputNumber v-model="form.low_stock_threshold" :min="0" :max-fraction-digits="0" :use-grouping="false" fluid :invalid="!! err('low_stock_threshold')" />
                            <small v-if="err('low_stock_threshold')" class="admin-error block">{{ err('low_stock_threshold') }}</small>
                        </div>

                        <div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full transition-all duration-500" :class="stockMeter.cls" :style="{ width: stockMeter.pct + '%' }"></div>
                            </div>
                            <p class="mt-1.5 text-xs text-gray-500">{{ form.stock_quantity ?? 0 }} units in stock</p>
                        </div>
                    </div>
                </div>

                <!-- Flash sale -->
                <div class="admin-card">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="admin-card-title">Flash sale</h2>
                            <p class="admin-card-sub">Set a timed discount window</p>
                        </div>
                        <ToggleSwitch v-model="form.is_flash_sale" />
                    </div>

                    <div v-if="form.is_flash_sale" class="mt-4 space-y-3">
                        <div v-if="flashState" class="inline-flex items-center gap-2 rounded-md px-2.5 py-1 text-xs font-medium" :class="flashState.cls">
                            <span class="h-1.5 w-1.5 rounded-full" :class="flashState.dot"></span>
                            {{ flashState.text }}
                        </div>

                        <div>
                            <label class="admin-label">Starts at</label>
                            <input v-model="form.flash_starts_at" type="datetime-local" class="admin-input" :class="err('flash_starts_at') ? 'admin-input-error' : ''" />
                            <small v-if="err('flash_starts_at')" class="admin-error block">{{ err('flash_starts_at') }}</small>
                        </div>
                        <div>
                            <label class="admin-label">Ends at</label>
                            <input v-model="form.flash_ends_at" type="datetime-local" class="admin-input" :class="err('flash_ends_at') ? 'admin-input-error' : ''" />
                            <small v-if="err('flash_ends_at')" class="admin-error block">{{ err('flash_ends_at') }}</small>
                        </div>

                        <div v-if="flashSaving" class="flex items-center justify-between rounded-lg border border-red-100 bg-red-50 px-4 py-3">
                            <div>
                                <p class="text-xs text-red-500">Flash price</p>
                                <p class="text-base font-semibold text-red-600">{{ money(form.flash_price) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-red-500">You save</p>
                                <p class="text-sm font-semibold text-red-600">{{ flashSaving.pct }}% · {{ money(flashSaving.amount) }}</p>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-400">Set the flash price under Pricing to see the saving.</p>
                    </div>
                    <p v-else class="mt-3 text-xs text-gray-400">Toggle on to schedule a flash sale. Set the flash price under Pricing.</p>
                </div>

                <!-- Shipping -->
                <div class="admin-card">
                    <h2 class="admin-card-title">Shipping</h2>
                    <p class="admin-card-sub mb-4">Used to auto-fill the parcel weight when booking a courier.</p>
                    <label class="admin-label">Weight per unit (grams)</label>
                    <InputNumber v-model="form.weight_grams" :min="1" :max="25000" :max-fraction-digits="0" :use-grouping="false" placeholder="e.g. 300" fluid :invalid="!! err('weight_grams')" />
                    <small v-if="err('weight_grams')" class="admin-error block">{{ err('weight_grams') }}</small>
                    <small v-else class="admin-hint block">Product only, without packaging. Leave blank if unknown.</small>
                </div>

                <!-- SEO -->
                <div class="admin-card">
                    <h2 class="admin-card-title">SEO</h2>
                    <p class="admin-card-sub mb-4">Optional — falls back to the product name and description if left blank.</p>
                    <div class="space-y-3">
                        <div>
                            <label class="admin-label">Meta title</label>
                            <InputText v-model="form.meta_title" :placeholder="form.name || 'Defaults to product name'" fluid />
                        </div>
                        <div>
                            <label class="admin-label">Meta description</label>
                            <Textarea v-model="form.meta_description" rows="2" auto-resize placeholder="Defaults to the short description (trimmed to 160 chars)" fluid />
                        </div>
                        <div>
                            <label class="admin-label">Meta keywords</label>
                            <InputText v-model="form.meta_keywords" placeholder="comma, separated, keywords" fluid />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky save bar -->
        <div class="fixed bottom-0 left-0 right-0 z-30 border-t border-gray-200 bg-white/95 backdrop-blur lg:left-64">
            <div class="flex max-w-full items-center justify-between gap-4 px-4 py-3 lg:px-6">
                <p class="hidden items-center gap-2 text-xs sm:flex" :class="dirty ? 'text-amber-600' : 'text-gray-400'">
                    <i class="pi" :class="dirty ? 'pi-exclamation-circle' : 'pi-info-circle'"></i>
                    {{ dirty ? 'You have unsaved changes.' : 'Changes are saved only when you click Save.' }}
                </p>

                <div class="ml-auto flex items-center gap-2">
                    <a :href="urls.back" class="admin-btn text-gray-500 hover:text-gray-800">Cancel</a>
                    <Button
                        :label="isEdit ? 'Save changes' : 'Publish product'"
                        :loading="saving"
                        @click="save"
                    />
                </div>
            </div>
        </div>

        <VariantDialog
            v-model:visible="variantDialog.visible"
            :variant="variantDialog.variant"
            :others="dialogOthers"
            :images="allImages"
            :product-id="productId"
            :check-sku-url="urls.checkSku"
            @save="onVariantSave"
        />
    </div>
</template>
