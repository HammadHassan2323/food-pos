<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    order: { type: Object, default: null },
    settings: { type: Object, default: () => ({}) },
    formatCurrency: { type: Function, required: true },
    showOnScreen: { type: Boolean, default: false },
});

const barcodeSvg = ref(null);

const formatDate = (value) =>
    new Intl.DateTimeFormat('en-PK', { dateStyle: 'medium' }).format(new Date(value));

const formatTime = (value) =>
    new Intl.DateTimeFormat('en-PK', { timeStyle: 'short' }).format(new Date(value));

const renderBarcode = async () => {
    await nextTick();
    if (props.order && barcodeSvg.value && typeof window !== 'undefined' && window.JsBarcode) {
        try {
            window.JsBarcode(barcodeSvg.value, props.order.order_number || `ORD-${props.order.id}`, {
                format: "CODE128",
                width: 2,
                height: 60,
                displayValue: false,
                margin: 5
            });
        } catch (e) {
            console.error('Barcode generation failed:', e);
        }
    }
};

watch(
    () => props.order,
    () => {
        renderBarcode();
    },
    { immediate: true, deep: true }
);
</script>

<template>
    <section v-if="order" :class="['receipt-print mx-auto max-w-sm bg-white px-4 py-6 text-[12px] text-stone-900', showOnScreen ? 'block' : 'hidden']">
        <div class="text-center">
            <img v-if="settings.logo_path" :src="settings.logo_path" alt="Shop logo" class="mx-auto mb-2 h-14 w-14 object-cover">
            <h1 class="text-lg font-bold uppercase">{{ settings.site_name }}</h1>
            <p>{{ settings.address }}</p>
            <p>{{ settings.phone_primary }}</p>
            <p v-if="settings.phone_secondary">{{ settings.phone_secondary }}</p>
        </div>

        <div class="mt-4 border-y border-dashed border-stone-400 py-2">
            <div class="flex justify-between"><span>Token #</span><span>{{ order.daily_token }}</span></div>
            <div class="flex justify-between"><span>Date</span><span>{{ formatDate(order.created_at || new Date()) }}</span></div>
            <div class="flex justify-between"><span>Time</span><span>{{ formatTime(order.created_at || new Date()) }}</span></div>
            <div class="flex justify-between"><span>Priority</span><span class="capitalize">{{ order.priority || 'normal' }}</span></div>
            <div class="flex justify-between"><span>Status</span><span>{{ order.status === 'completed' ? 'Paid' : 'Unpaid' }}</span></div>
            <div class="flex justify-between"><span>Served</span><span>{{ order.is_served ? 'Yes' : 'No' }}</span></div>
        </div>

        <table class="mt-3 w-full border-collapse text-left">
            <thead>
                <tr class="border-y border-stone-300">
                    <th class="py-2 font-semibold">Item</th>
                    <th class="py-2 text-center font-semibold">Qty</th>
                    <th class="py-2 text-right font-semibold">Price</th>
                    <th class="py-2 text-right font-semibold">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in order.items" :key="item.id" class="border-b border-stone-200 align-top">
                    <td class="py-2 pr-2">
                        <div>{{ item.item_name || item.product?.name || item.deal?.name }}</div>
                        <div v-if="item.note" class="text-[10px] text-stone-500">{{ item.note }}</div>
                    </td>
                    <td class="py-2 text-center">{{ item.quantity }}</td>
                    <td class="py-2 text-right">{{ formatCurrency(item.unit_price) }}</td>
                    <td class="py-2 text-right">{{ formatCurrency(item.subtotal) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="mt-3 space-y-1 border-t border-dashed border-stone-400 pt-3">
            <div class="flex justify-between"><span>Subtotal</span><span>{{ formatCurrency(order.subtotal_amount) }}</span></div>
            <div class="flex justify-between text-sm font-bold"><span>Grand Total</span><span>{{ formatCurrency(order.total_amount) }}</span></div>
        </div>

        <div class="mt-4 text-center text-[10px] uppercase tracking-[0.18em] text-stone-500">
            {{ settings.receipt_footer_message }}
        </div>
        <div class="mt-1 text-center text-[10px] text-stone-500">
            Complaints: {{ settings.phone_primary }}
        </div>

        <!-- Receipt Barcode - Scan to bill table -->
        <div v-if="order" class="mt-6 flex justify-center">
            <svg ref="barcodeSvg" class="h-[60px] w-[220px]"></svg>
        </div>
    </section>
</template>
