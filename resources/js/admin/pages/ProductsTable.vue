<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import axios from 'axios';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import Select from 'primevue/select';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    urls: { type: Object, required: true },
    can: { type: Object, default: () => ({ edit: false }) },
});

const toast = useToast();
const confirm = useConfirm();

// ── State ────────────────────────────────────────────────────────────
const rows = ref([]);
const total = ref(0);
const counts = ref({ total: 0, published: 0, low: 0, out: 0, untracked: 0 });
const loading = ref(false);
const selection = ref([]);

const filters = reactive({
    search: '',
    category: null,
    status: 'all',
    stock: 'all',
    featured: '',
    flash: false,
});

const paging = reactive({
    page: 1,
    perPage: 25,
    sortField: 'created_at',
    sortOrder: -1, // 1 = asc, -1 = desc
});

const statusOptions = [
    { label: 'All statuses', value: 'all' },
    { label: 'Published', value: 'published' },
    { label: 'Draft', value: 'draft' },
    { label: 'Archived', value: 'archived' },
];

const stockOptions = [
    { label: 'All stock', value: 'all' },
    { label: 'Low stock', value: 'low' },
    { label: 'Out of stock', value: 'out' },
    { label: 'Not tracked', value: 'untracked' },
];

const featuredOptions = [
    { label: 'Any featured', value: '' },
    { label: 'Featured only', value: '1' },
    { label: 'Not featured', value: '0' },
];

const categoryOptions = computed(() =>
    props.categories.map((c) => ({ label: c.name, value: c.id }))
);

const hasActiveFilters = computed(
    () =>
        filters.search.trim() !== '' ||
        filters.category !== null ||
        filters.status !== 'all' ||
        filters.stock !== 'all' ||
        filters.featured !== '' ||
        filters.flash ||
        paging.sortField !== 'created_at' ||
        paging.sortOrder !== -1
);

// ── Stat chips (clickable quick filters) ─────────────────────────────
function setQuick(status, stock) {
    filters.status = status;
    filters.stock = stock;
}

const statCards = computed(() => [
    {
        key: 'total', label: 'Total', value: counts.value.total,
        color: 'bg-gray-800', ring: 'ring-gray-200',
        active: filters.status === 'all' && filters.stock === 'all',
        apply: () => setQuick('all', 'all'),
    },
    {
        key: 'published', label: 'Published', value: counts.value.published,
        color: 'bg-green-500', ring: 'ring-green-200',
        active: filters.status === 'published',
        apply: () => setQuick(filters.status === 'published' ? 'all' : 'published', 'all'),
    },
    {
        key: 'low', label: 'Low Stock', value: counts.value.low,
        color: 'bg-amber-500', ring: 'ring-amber-200',
        active: filters.stock === 'low',
        apply: () => setQuick('all', filters.stock === 'low' ? 'all' : 'low'),
    },
    {
        key: 'out', label: 'Out of Stock', value: counts.value.out,
        color: 'bg-red-500', ring: 'ring-red-200',
        active: filters.stock === 'out',
        apply: () => setQuick('all', filters.stock === 'out' ? 'all' : 'out'),
    },
    {
        key: 'untracked', label: 'Not Tracked', value: counts.value.untracked,
        color: 'bg-blue-500', ring: 'ring-blue-200',
        active: filters.stock === 'untracked',
        apply: () => setQuick('all', filters.stock === 'untracked' ? 'all' : 'untracked'),
    },
]);

// ── Helpers ──────────────────────────────────────────────────────────
const numberFormat = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function money(n) {
    return '৳' + numberFormat.format(n).replace(/\.00$/, '');
}

function url(template, id) {
    return template.replace('__ID__', id);
}

function stockTag(row) {
    switch (row.stock_state) {
        case 'untracked': return { value: 'Not tracked', severity: 'secondary' };
        case 'out':       return { value: 'Out of stock', severity: 'danger' };
        case 'low':       return { value: `Low · ${row.stock_quantity}`, severity: 'warn' };
        default:          return { value: `${row.stock_quantity} in stock`, severity: 'success' };
    }
}

function statusTag(status) {
    switch (status) {
        case 'published': return 'success';
        case 'archived':  return 'warn';
        default:          return 'secondary';
    }
}

function notifyError(e) {
    const status = e?.response?.status;
    let detail = e?.response?.data?.message || 'Something went wrong. Please try again.';

    if (status === 419 || status === 401) {
        detail = 'Your session has expired. Please reload the page.';
    } else if (status === 403) {
        detail = 'You don’t have permission to do that.';
    }

    toast.add({ severity: 'error', summary: 'Error', detail, life: 5000 });
}

function notifySuccess(detail) {
    toast.add({ severity: 'success', summary: 'Done', detail, life: 3000 });
}

// ── Data loading ─────────────────────────────────────────────────────
let controller = null;

function buildParams() {
    const params = {
        page: paging.page,
        per_page: paging.perPage,
        sort: paging.sortField,
        direction: paging.sortOrder === 1 ? 'asc' : 'desc',
        status: filters.status,
        stock: filters.stock,
    };

    if (filters.search.trim() !== '') params.search = filters.search.trim();
    if (filters.category) params.category_id = filters.category;
    if (filters.featured !== '') params.featured = filters.featured;
    if (filters.flash) params.flash_sale = 1;

    return params;
}

async function load() {
    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;

    try {
        const { data } = await axios.get(props.urls.data, {
            params: buildParams(),
            signal: current.signal,
        });

        rows.value = data.data;
        total.value = data.meta.total;
        counts.value = data.counts;
    } catch (e) {
        if (axios.isCancel(e)) return;
        notifyError(e);
    } finally {
        if (controller === current) loading.value = false;
    }
}

function applyFilters() {
    paging.page = 1;
    selection.value = [];
    load();
}

function resetFilters() {
    filters.search = '';
    filters.category = null;
    filters.status = 'all';
    filters.stock = 'all';
    filters.featured = '';
    filters.flash = false;
    paging.sortField = 'created_at';
    paging.sortOrder = -1;
}

let searchTimer = null;

watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(applyFilters, 300);
    }
);

watch(
    () => [filters.category, filters.status, filters.stock, filters.featured, filters.flash],
    applyFilters
);

function onPage(event) {
    paging.page = event.page + 1;
    paging.perPage = event.rows;
    load();
}

function onSort(event) {
    paging.sortField = event.sortField;
    paging.sortOrder = event.sortOrder;
    paging.page = 1;
    load();
}

function onRowClick(event) {
    const target = event.originalEvent?.target;
    if (target?.closest('a, button, input, label, select, textarea, .p-checkbox')) return;
    window.location.href = event.data.edit_url;
}

// ── Row actions ──────────────────────────────────────────────────────
function replaceRow(updated) {
    const index = rows.value.findIndex((r) => r.id === updated.id);
    if (index !== -1) rows.value[index] = updated;
}

async function toggle(row, kind) {
    const template = kind === 'active' ? props.urls.toggleActive : props.urls.toggleFeatured;

    try {
        const { data } = await axios.post(url(template, row.id));
        replaceRow(data.data);
        notifySuccess(data.message);
    } catch (e) {
        notifyError(e);
    }
}

function confirmDelete(row) {
    confirm.require({
        header: 'Delete product',
        message: `Delete “${row.name}” entirely? This cannot be undone.`,
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
        acceptProps: { label: 'Delete', severity: 'danger' },
        accept: () => destroyRow(row),
    });
}

async function reloadAfterRemoval(removedCount) {
    if (rows.value.length <= removedCount && paging.page > 1) {
        paging.page -= 1;
    }
    await load();
}

async function destroyRow(row) {
    try {
        const { data } = await axios.delete(url(props.urls.destroy, row.id));
        selection.value = selection.value.filter((r) => r.id !== row.id);
        notifySuccess(data.message);
        await reloadAfterRemoval(1);
    } catch (e) {
        notifyError(e);
    }
}

// ── Bulk actions ─────────────────────────────────────────────────────
async function runBulk(action) {
    const ids = selection.value.map((r) => r.id);
    if (ids.length === 0) return;

    try {
        const { data } = await axios.post(props.urls.bulk, { action, ids });
        notifySuccess(data.message);
        selection.value = [];
        await reloadAfterRemoval(action === 'delete' ? ids.length : 0);
    } catch (e) {
        notifyError(e);
    }
}

function confirmBulkDelete() {
    confirm.require({
        header: 'Delete products',
        message: `Permanently delete ${selection.value.length} selected product(s)? This cannot be undone.`,
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
        acceptProps: { label: 'Delete', severity: 'danger' },
        accept: () => runBulk('delete'),
    });
}

// ── Lifecycle ────────────────────────────────────────────────────────
onMounted(load);

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    controller?.abort();
});
</script>

<template>
    <div class="space-y-5">
        <Toast position="top-right" />
        <ConfirmDialog />

                <!-- Quick views (tabs) -->
        <div class="flex items-center gap-1 overflow-x-auto border-b border-gray-200">
            <button
                v-for="card in statCards"
                :key="card.key"
                type="button"
                class="shrink-0 inline-flex items-center gap-2 px-3 py-2.5 text-sm font-medium border-b-2 transition"
                :class="card.active
                    ? 'border-primary-600 text-primary-700'
                    : 'border-transparent text-gray-500 hover:text-gray-800'"
                @click="card.apply()"
            >
                {{ card.label }}
                <span
                    class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold tabular-nums"
                    :class="card.active ? 'bg-primary-50 text-primary-700' : 'bg-gray-100 text-gray-600'"
                >{{ card.value }}</span>
            </button>
        </div>

        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-2">
            <IconField class="flex-1 min-w-[220px] max-w-md">
                <InputIcon class="pi pi-search" />
                <InputText v-model="filters.search" placeholder="Search name, slug, category or tag" size="small" fluid />
            </IconField>

            <Select
                v-model="filters.category"
                :options="categoryOptions"
                option-label="label"
                option-value="value"
                placeholder="Category"
                size="small"
                filter
                show-clear
                class="w-full sm:w-44"
            />
            <Select
                v-model="filters.status"
                :options="statusOptions"
                option-label="label"
                option-value="value"
                size="small"
                class="w-full sm:w-36"
            />
            <Select
                v-model="filters.stock"
                :options="stockOptions"
                option-label="label"
                option-value="value"
                size="small"
                class="w-full sm:w-36"
            />
            <Select
                v-model="filters.featured"
                :options="featuredOptions"
                option-label="label"
                option-value="value"
                size="small"
                class="w-full sm:w-36"
            />
            <Button
                label="Flash sale"
                icon="pi pi-bolt"
                size="small"
                :severity="filters.flash ? 'warn' : 'secondary'"
                :outlined="! filters.flash"
                @click="filters.flash = ! filters.flash"
            />
            <Button
                v-if="hasActiveFilters"
                label="Reset"
                icon="pi pi-times"
                size="small"
                severity="secondary"
                text
                @click="resetFilters"
            />
        </div>

        <!-- Bulk bar -->
        <div
            v-if="can.edit && selection.length"
            class="flex flex-wrap items-center gap-2 rounded-lg border border-primary-100 bg-primary-50 px-3 py-2"
        >
            <span class="text-sm font-semibold text-primary-700 mr-1">{{ selection.length }} selected</span>
            <Button label="Activate" size="small" severity="secondary" outlined @click="runBulk('activate')" />
            <Button label="Deactivate" size="small" severity="secondary" outlined @click="runBulk('deactivate')" />
            <Button label="Draft" size="small" severity="secondary" outlined @click="runBulk('draft')" />
            <Button label="Feature" size="small" severity="secondary" outlined @click="runBulk('feature')" />
            <Button label="Unfeature" size="small" severity="secondary" outlined @click="runBulk('unfeature')" />
            <Button label="Delete" icon="pi pi-trash" size="small" severity="danger" outlined @click="confirmBulkDelete" />
            <Button label="Clear" size="small" severity="secondary" text @click="selection = []" />
        </div>

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <DataTable
                v-model:selection="selection"
                :value="rows"
                data-key="id"
                lazy
                paginator
                scrollable
                row-hover
                size="small"
                :rows="paging.perPage"
                :first="(paging.page - 1) * paging.perPage"
                :total-records="total"
                :rows-per-page-options="[10, 25, 50, 100]"
                :loading="loading"
                :sort-field="paging.sortField"
                :sort-order="paging.sortOrder"
                paginator-template="RowsPerPageDropdown FirstPageLink PrevPageLink CurrentPageReport NextPageLink LastPageLink"
                current-page-report-template="{first}–{last} of {totalRecords}"
                table-style="min-width: 64rem"
                :row-class="() => 'cursor-pointer'"
                @page="onPage"
                @sort="onSort"
                @row-click="onRowClick"
            >
                <template #empty>
                    <div class="py-10 text-center text-gray-500 text-sm">No products match your filters.</div>
                </template>

                <Column v-if="can.edit" selection-mode="multiple" header-style="width: 3rem" />

                <Column field="name" header="Product" sortable>
                    <template #body="{ data }">
                        <div class="flex items-center gap-3">
                            <img
                                v-if="data.image_url"
                                :src="data.image_url"
                                :alt="data.name"
                                class="w-11 h-11 rounded-xl object-cover border border-gray-100 shrink-0"
                            />
                            <div
                                v-else
                                class="w-11 h-11 rounded-xl bg-gray-100 border border-gray-100 flex items-center justify-center shrink-0"
                            >
                                <i class="pi pi-image text-gray-300"></i>
                            </div>

                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <a
                                        :href="data.edit_url"
                                        class="text-sm font-black text-gray-900 hover:text-primary-600 transition truncate max-w-[260px]"
                                    >{{ data.name }}</a>

                                    <button
                                        v-if="can.edit"
                                        type="button"
                                        class="shrink-0 transition"
                                        :class="data.is_featured ? 'text-amber-400 hover:text-amber-500' : 'text-gray-300 hover:text-amber-300'"
                                        :title="data.is_featured ? 'Featured — click to remove' : 'Click to feature'"
                                        @click.stop="toggle(data, 'featured')"
                                    >
                                        <i :class="data.is_featured ? 'pi pi-star-fill' : 'pi pi-star'"></i>
                                    </button>
                                    <i v-else-if="data.is_featured" class="pi pi-star-fill text-amber-400"></i>

                                    <i v-if="data.is_flash_sale" class="pi pi-bolt text-orange-500" title="Flash sale"></i>
                                </div>
                                <p class="text-[11px] font-mono text-gray-400 mt-0.5 truncate max-w-[260px]">/{{ data.slug }}</p>
                            </div>
                        </div>
                    </template>
                </Column>

                <Column header="Category">
                    <template #body="{ data }">
                        <span class="text-sm text-gray-600 font-medium">{{ data.category ?? '—' }}</span>
                    </template>
                </Column>

                <Column field="base_price" header="Price" sortable>
                    <template #body="{ data }">
                        <div class="whitespace-nowrap">
                            <template v-if="data.price_range">
                                <p class="text-sm font-black text-gray-900">
                                    {{ money(data.price_range.min) }} – {{ money(data.price_range.max) }}
                                </p>
                                <p class="text-[11px] text-gray-400">{{ data.variants_count }} variants</p>
                            </template>
                            <template v-else-if="data.discount_price">
                                <p class="text-sm font-black text-primary-600">{{ money(data.discount_price) }}</p>
                                <p class="text-[11px] text-gray-400 line-through">{{ money(data.base_price) }}</p>
                            </template>
                            <template v-else>
                                <p class="text-sm font-black text-gray-900">{{ money(data.base_price) }}</p>
                            </template>
                        </div>
                    </template>
                </Column>

                <Column field="stock_quantity" header="Stock" sortable>
                    <template #body="{ data }">
                        <Tag v-bind="stockTag(data)" />
                    </template>
                </Column>

                <Column field="is_active" header="Status" sortable>
                    <template #body="{ data }">
                        <div class="flex flex-col items-start gap-1.5">
                            <button
                                v-if="can.edit"
                                type="button"
                                class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full border transition"
                                :class="data.is_active
                                    ? 'bg-green-50 text-green-700 border-green-200 hover:bg-green-100'
                                    : 'bg-red-50 text-red-600 border-red-200 hover:bg-red-100'"
                                :title="data.is_active ? 'Click to deactivate' : 'Click to activate'"
                                @click.stop="toggle(data, 'active')"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="data.is_active ? 'bg-green-500' : 'bg-red-500'"></span>
                                {{ data.is_active ? 'Active' : 'Inactive' }}
                            </button>
                            <Tag v-else :value="data.is_active ? 'Active' : 'Inactive'" :severity="data.is_active ? 'success' : 'danger'" />

                            <Tag :value="data.status" :severity="statusTag(data.status)" class="capitalize" />
                        </div>
                    </template>
                </Column>

                <Column field="created_at" header="Added" sortable>
                    <template #body="{ data }">
                        <span class="text-sm text-gray-500 whitespace-nowrap">{{ data.created_at }}</span>
                    </template>
                </Column>

                <Column header="Actions" body-class="text-right" header-class="text-right">
                    <template #body="{ data }">
                        <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                            <Button
                                as="a"
                                :href="data.view_url"
                                target="_blank"
                                rel="noopener"
                                icon="pi pi-eye"
                                severity="secondary"
                                text
                                rounded
                                size="small"
                                aria-label="View on store"
                                title="View on store"
                            />
                            <Button
                                as="a"
                                :href="data.edit_url"
                                icon="pi pi-pencil"
                                severity="secondary"
                                text
                                rounded
                                size="small"
                                aria-label="Edit"
                                title="Edit"
                            />
                            <Button
                                v-if="can.edit"
                                icon="pi pi-trash"
                                severity="danger"
                                text
                                rounded
                                size="small"
                                aria-label="Delete"
                                title="Delete"
                                @click.stop="confirmDelete(data)"
                            />
                        </div>
                    </template>
                </Column>
            </DataTable>
        </div>
    </div>
</template>
