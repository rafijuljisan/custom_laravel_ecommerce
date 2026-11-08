<script setup>
import { reactive, ref, watch } from 'vue';
import axios from 'axios';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import ToggleSwitch from 'primevue/toggleswitch';
import Button from 'primevue/button';

const props = defineProps({
    visible: { type: Boolean, default: false },
    /** Variant being edited, or null when adding a new one. */
    variant: { type: Object, default: null },
    /** All OTHER variants in the form (used for duplicate checks). */
    others: { type: Array, default: () => [] },
    /** Gallery images: [{ ref, thumb }] */
    images: { type: Array, default: () => [] },
    productId: { type: Number, default: null },
    checkSkuUrl: { type: String, required: true },
});

const emit = defineEmits(['update:visible', 'save']);

const blank = () => ({
    id: null,
    _key: null,
    sku: '',
    variant_title: '',
    attribute_name: '',
    attribute_value: '',
    price_adjustment: 0,
    price_override: null,
    image_ref: null,
    track_stock: true,
    stock_quantity: 0,
});

const draft = reactive(blank());
const errs = reactive({});
const checking = ref(false);

function clearErrors() {
    Object.keys(errs).forEach((k) => delete errs[k]);
}

watch(
    () => props.visible,
    (open) => {
        if (! open) return;
        Object.assign(draft, blank(), props.variant ? { ...props.variant } : {});
        clearErrors();
    }
);

const lower = (s) => String(s ?? '').trim().toLowerCase();

function validateLocal() {
    clearErrors();

    const name = String(draft.attribute_name ?? '').trim();
    const value = String(draft.attribute_value ?? '').trim();
    const sku = String(draft.sku ?? '').trim().toUpperCase();

    if (! name) errs.attribute_name = 'Attribute is required, e.g. Size, Color or Weight.';
    if (! value) errs.attribute_value = 'Value is required, e.g. 500gm, Red or XL.';

    if (sku) {
        if (sku.length > 100) {
            errs.sku = 'SKU is too long (maximum 100 characters).';
        } else if (! /^[A-Za-z0-9][A-Za-z0-9\-_.]*$/.test(sku)) {
            errs.sku = 'Use letters, numbers, - _ . only, starting with a letter or number.';
        } else if (props.others.some((o) => String(o.sku ?? '').toUpperCase() === sku)) {
            errs.sku = `The SKU "${sku}" is already used by another variant in this list.`;
        }
    }

    if (name && value && props.others.some((o) => lower(o.attribute_name) === lower(name) && lower(o.attribute_value) === lower(value))) {
        errs.attribute_value = `This product already has a variant with ${name}: ${value}. Edit that one instead.`;
    }

    if (draft.price_adjustment === null || draft.price_adjustment === '') {
        errs.price_adjustment = 'Enter 0 if the price does not change.';
    }

    if (draft.price_override !== null && draft.price_override !== '' && Number(draft.price_override) < 0) {
        errs.price_override = 'Override price cannot be negative.';
    }

    if (draft.stock_quantity === null || draft.stock_quantity === '' || Number(draft.stock_quantity) < 0) {
        errs.stock_quantity = 'Stock must be a whole number, 0 or more.';
    }

    return Object.keys(errs).length === 0;
}

async function submit() {
    if (! validateLocal()) return;

    const sku = String(draft.sku ?? '').trim().toUpperCase();

    if (sku) {
        checking.value = true;
        try {
            const { data } = await axios.post(props.checkSkuUrl, {
                sku,
                variant_id: draft.id,
                product_id: props.productId,
            });

            if (! data.ok) {
                errs.sku = data.message;
                return;
            }
        } catch (e) {
            errs.sku = 'Could not verify the SKU right now. Please try again.';
            return;
        } finally {
            checking.value = false;
        }
    }

    emit('save', {
        id: draft.id,
        _key: draft._key,
        sku,
        variant_title: String(draft.variant_title ?? '').trim(),
        attribute_name: String(draft.attribute_name).trim(),
        attribute_value: String(draft.attribute_value).trim(),
        price_adjustment: Number(draft.price_adjustment),
        price_override: draft.price_override === null || draft.price_override === '' ? null : Number(draft.price_override),
        image_ref: draft.image_ref || null,
        track_stock: !! draft.track_stock,
        stock_quantity: Math.trunc(Number(draft.stock_quantity)),
    });

    emit('update:visible', false);
}
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        :header="draft._key ? 'Edit variant' : 'Add variant'"
        :style="{ width: '44rem' }"
        :breakpoints="{ '768px': '95vw' }"
        :draggable="false"
        @update:visible="emit('update:visible', $event)"
    >
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="admin-label">SKU <span class="font-normal text-gray-400">· optional</span></label>
                <InputText v-model="draft.sku" placeholder="Auto if blank" class="uppercase" fluid :invalid="!! errs.sku" />
                <small v-if="errs.sku" class="admin-error block">{{ errs.sku }}</small>
                <small v-else class="admin-hint block">Leave blank to generate a unique code, e.g. P54-500GM.</small>
            </div>

            <div>
                <label class="admin-label">Variant title <span class="font-normal text-gray-400">· optional</span></label>
                <InputText v-model="draft.variant_title" placeholder="e.g. Pro Max Edition" fluid />
            </div>

            <div>
                <label class="admin-label">Attribute <span class="text-red-500">*</span></label>
                <InputText v-model="draft.attribute_name" placeholder="e.g. Size" fluid :invalid="!! errs.attribute_name" />
                <small v-if="errs.attribute_name" class="admin-error block">{{ errs.attribute_name }}</small>
            </div>

            <div>
                <label class="admin-label">Value <span class="text-red-500">*</span></label>
                <InputText v-model="draft.attribute_value" placeholder="e.g. 100ml" fluid :invalid="!! errs.attribute_value" />
                <small v-if="errs.attribute_value" class="admin-error block">{{ errs.attribute_value }}</small>
            </div>

            <div>
                <label class="admin-label">Price (+/-) <span class="text-red-500">*</span></label>
                <InputNumber
                    v-model="draft.price_adjustment"
                    :min="-9999999"
                    :max-fraction-digits="2"
                    :use-grouping="false"
                    prefix="৳ "
                    fluid
                    :invalid="!! errs.price_adjustment"
                />
                <small v-if="errs.price_adjustment" class="admin-error block">{{ errs.price_adjustment }}</small>
                <small v-else class="admin-hint block">Added to the product price. Use a negative number for a discount.</small>
            </div>

            <div>
                <label class="admin-label">Override price <span class="font-normal text-gray-400">· optional</span></label>
                <InputNumber
                    v-model="draft.price_override"
                    :min="0"
                    :max-fraction-digits="2"
                    :use-grouping="false"
                    prefix="৳ "
                    placeholder="Absolute price"
                    fluid
                    :invalid="!! errs.price_override"
                />
                <small v-if="errs.price_override" class="admin-error block">{{ errs.price_override }}</small>
                <small v-else class="admin-hint block">Replaces the final price completely.</small>
            </div>

            <div class="sm:col-span-2">
                <div class="mb-1.5 flex items-center justify-between">
                    <label class="text-xs font-medium text-gray-600">Stock quantity</label>
                    <span class="flex items-center gap-2 text-xs text-gray-500">
                        Track stock
                        <ToggleSwitch v-model="draft.track_stock" />
                    </span>
                </div>
                <InputNumber
                    v-model="draft.stock_quantity"
                    :min="0"
                    :max-fraction-digits="0"
                    :use-grouping="false"
                    :disabled="! draft.track_stock"
                    fluid
                    :invalid="!! errs.stock_quantity"
                />
                <small v-if="errs.stock_quantity" class="admin-error block">{{ errs.stock_quantity }}</small>
                <small v-else-if="! draft.track_stock" class="admin-hint block">Not tracked — always purchasable.</small>
            </div>

            <div class="sm:col-span-2">
                <label class="admin-label">
                    Variant image <span class="font-normal text-gray-400">· optional, pick from the product gallery</span>
                </label>

                <div v-if="images.length" class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="flex h-14 w-14 items-center justify-center rounded-lg border-2 text-[10px] font-medium transition"
                        :class="! draft.image_ref ? 'border-primary-500 bg-primary-50 text-primary-600' : 'border-gray-200 bg-white text-gray-400'"
                        @click="draft.image_ref = null"
                    >None</button>

                    <button
                        v-for="img in images"
                        :key="img.ref"
                        type="button"
                        class="h-14 w-14 overflow-hidden rounded-lg border-2 transition"
                        :class="draft.image_ref === img.ref ? 'border-primary-500 ring-2 ring-primary-200' : 'border-gray-200'"
                        @click="draft.image_ref = img.ref"
                    >
                        <img :src="img.thumb" alt="" class="h-full w-full object-cover" />
                    </button>
                </div>
                <p v-else class="text-xs text-gray-400">Add gallery images first, then assign one here.</p>
            </div>
        </div>

        <template #footer>
            <Button label="Cancel" severity="secondary" text @click="emit('update:visible', false)" />
            <Button :label="draft._key ? 'Update variant' : 'Add variant'" :loading="checking" @click="submit" />
        </template>
    </Dialog>
</template>
