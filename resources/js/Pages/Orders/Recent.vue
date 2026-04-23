<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Receipt from '../../Components/Receipt.vue';

const props = defineProps({
    recentOrders: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
});

const recentOrders = ref([...props.recentOrders]);
const receiptOrder = ref(null);
const settlementModal = reactive({
    open: false,
    order: null,
    payment_method: 'cash',
});
const successMessage = ref('');
const showSuccessModal = ref(false);

const showSuccess = (message) => {
    successMessage.value = message;
    showSuccessModal.value = true;
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    successMessage.value = '';
};

const showReceipt = (order) => {
    receiptOrder.value = order;
};

const closeReceipt = () => {
    receiptOrder.value = null;
};

const printReceipt = () => {
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    if (!printWindow) return;
    
    const settings = props.settings || {};
    const order = receiptOrder.value;
    
    let itemsHtml = '';
    order.items.forEach(item => {
        itemsHtml += `<tr><td style="padding:8px 0;border-bottom:1px solid #eee;">${item.quantity}x ${item.item_name || item.product?.name || item.deal?.name}</td><td style="padding:8px 0;border-bottom:1px solid #eee;text-align:right;">${currency(item.subtotal)}</td></tr>`;
    });
    
    const taxRate = settings.tax_rate || 0;
    const taxAmount = (order.total_amount * taxRate) / (100 + taxRate);
    const subtotal = order.total_amount - taxAmount;
    
    const receiptHtml = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt - ${order.order_number}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Courier New', monospace; font-size: 12px; line-height: 1.4; padding: 10px; }
                .header { text-align: center; margin-bottom: 15px; }
                .header h1 { font-size: 18px; margin-bottom: 5px; }
                .header p { font-size: 10px; color: #666; }
                .info { margin-bottom: 15px; }
                .info p { margin: 2px 0; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
                .totals tr:last-child { font-weight: bold; font-size: 14px; }
                .footer { text-align: center; font-size: 10px; color: #666; margin-top: 20px; }
                @media print { body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>${settings.site_name || 'Restaurant'}</h1>
                <p>${settings.address || ''}</p>
                <p>${settings.phone_primary || ''}</p>
            </div>
            <div class="info">
                <p><strong>Order:</strong> ${order.order_number}</p>
                <p><strong>Type:</strong> ${order.order_type === 'dine_in' ? 'Dine-in' : 'Takeaway'}</p>
                <p><strong>Date:</strong> ${new Date().toLocaleString()}</p>
            </div>
            <table>
                <tbody>
                    ${itemsHtml}
                </tbody>
            </table>
            <table class="totals">
                <tbody>
                    <tr><td>Subtotal</td><td style="text-align:right;">${currency(subtotal)}</td></tr>
                    <tr><td>Tax (${taxRate}%)</td><td style="text-align:right;">${currency(taxAmount)}</td></tr>
                    <tr><td>Total</td><td style="text-align:right;">${currency(order.total_amount)}</td></tr>
                </tbody>
            </table>
            <div class="footer">
                <p>${settings.receipt_footer_message || 'Thank you!'}</p>
            </div>
        </body>
        </html>
    `;
    
    printWindow.document.write(receiptHtml);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); }, 250);
};

const currency = (value) =>
    new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(value ?? 0);

const openSettlement = (order) => {
    settlementModal.order = order;
    settlementModal.payment_method = 'cash';
    settlementModal.open = true;
};

const settleOrder = () => {
    if (!settlementModal.order) return;

    router.post(`/orders/${settlementModal.order.id}/pay`, {
        payment_method: settlementModal.payment_method,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            settlementModal.order.is_served = true;
            settlementModal.open = false;
            showSuccess('Order marked paid successfully.');
        },
    });
};

const deleteOrder = (order) => {
    if (!window.confirm(`Delete order ${order.order_number}? This cannot be undone.`)) {
        return;
    }

    router.delete(`/orders/${order.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            recentOrders.value = recentOrders.value.filter((item) => item.id !== order.id);
            showSuccess('Order deleted successfully.');
        },
    });
};

const serveOrder = (order) => {
    if (!order || order.order_type !== 'takeaway') return;

    router.post(`/orders/${order.id}/serve`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            order.is_served = true;
            showSuccess('Takeaway order marked as served.');
        },
    });
};
</script>

<template>
    <div class="min-h-screen bg-stone-100 text-stone-900">
        <div class="mx-auto max-w-[1600px] px-5 py-6 lg:px-8">
            <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.28em] text-orange-500">Order history</p>
                    <h1 class="mt-1 text-3xl font-semibold tracking-tight text-stone-900">Recent Orders</h1>
                    <p class="mt-2 text-sm text-stone-500">Review today's recent orders on a dedicated page.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-stone-700 transition hover:bg-stone-50" @click="router.visit('/pos')">
                        Back to POS
                    </button>
                </div>
            </div>

            <section class="grid gap-4 lg:grid-cols-[1fr_320px]">
                <div class="space-y-4">
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                        <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Summary</p>
                        <p class="mt-3 text-3xl font-semibold text-stone-900">{{ recentOrders.length }} recent orders</p>
                        <p class="mt-2 text-sm text-stone-500">Showing today's recent order activity in one place.</p>
                    </div>

                    <div v-if="recentOrders.length === 0" class="rounded-3xl border border-dashed border-stone-300 bg-white/80 p-8 text-center">
                        <p class="text-xl font-semibold text-stone-700">No recent orders yet</p>
                        <p class="mt-2 text-sm text-stone-500">Place a new order from the POS screen to populate this list.</p>
                    </div>

                    <div v-for="order in recentOrders" :key="order.id" class="rounded-[2rem] border border-stone-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.25em] text-orange-500">{{ order.order_number }}</p>
                                <h2 class="mt-2 text-xl font-semibold text-stone-900">{{ order.order_type === 'dine_in' ? (order.table?.name || 'Dine-in') : 'Takeaway' }}</h2>
                                <p class="mt-1 text-sm text-stone-500 capitalize">Priority: {{ order.priority || 'normal' }}</p>
                                <p class="mt-2 text-sm text-stone-500">{{ order.status === 'completed' ? 'Paid' : 'Pending' }}<span v-if="order.order_type === 'takeaway'"> • {{ order.is_served ? 'Served' : 'Not served' }}</span></p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-semibold text-orange-500">{{ currency(order.total_amount) }}</p>
                                <p class="mt-1 text-sm text-stone-500">{{ order.customer_name || 'Guest' }}</p>
                            </div>
                        </div>

                        <div class="mt-5 rounded-3xl border border-stone-200 bg-stone-50 p-4 text-sm text-stone-700">
                            <p class="font-semibold text-stone-900">Items</p>
                            <ul class="mt-3 space-y-3">
                                <li v-for="item in order.items" :key="item.id" class="flex items-center justify-between gap-3 text-stone-600">
                                    <span>{{ item.quantity }}x {{ item.item_name || item.product?.name || item.deal?.name }}</span>
                                    <span class="font-semibold text-stone-900">{{ currency(item.subtotal) }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <button type="button" class="rounded-2xl border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-700 transition hover:bg-stone-50" @click="deleteOrder(order)">
                                Delete
                            </button>
                            <button type="button" class="rounded-2xl border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-700 transition hover:bg-stone-50" @click="showReceipt(order)">
                                Show receipt
                            </button>
                            <button v-if="order.order_type === 'takeaway' && !order.is_served" type="button" class="rounded-2xl bg-emerald-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-400" @click="serveOrder(order)">
                                Mark served
                            </button>
                            <button v-if="order.status !== 'completed'" type="button" class="rounded-2xl border border-orange-500 bg-orange-500/10 px-4 py-2 text-sm font-semibold text-orange-500 transition hover:bg-orange-500/20" @click="openSettlement(order)">
                                Settle
                            </button>
                        </div>
                    </div>
                </div>

                <aside class="space-y-4">
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                        <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Help</p>
                        <p class="mt-3 text-sm text-stone-500">Use the main POS page to build or update orders and return here to review today's order history.</p>
                    </div>
                    <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                        <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Location</p>
                        <p class="mt-3 text-sm text-stone-500">{{ settings?.site_name || 'Restaurant POS' }}</p>
                    </div>
                </aside>
            </section>
        </div>

        <div v-if="settlementModal.open" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-[2rem] bg-white p-6 shadow-2xl">
                <p class="text-sm uppercase tracking-[0.3em] text-emerald-500">Settle Order</p>
                <h2 class="mt-2 text-2xl font-semibold text-stone-900">{{ settlementModal.order?.order_number }}</h2>
                <p class="mt-2 text-sm text-stone-500">Choose payment method for this order.</p>

                <div class="mt-4 space-y-4">
                    <select v-model="settlementModal.payment_method" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm outline-none">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                    </select>

                    <div class="rounded-3xl bg-stone-50 p-4 text-sm text-stone-600">
                        <div class="flex items-center justify-between"><span>Total</span><span>{{ currency(settlementModal.order?.total_amount) }}</span></div>
                    </div>
                </div>

                <div class="mt-5 flex gap-3">
                    <button type="button" class="flex-1 rounded-2xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-white" @click="settleOrder">
                        Confirm payment
                    </button>
                    <button type="button" class="flex-1 rounded-2xl border border-stone-200 px-4 py-3 text-sm font-semibold text-stone-700" @click="settlementModal.open = false">
                        Cancel
                    </button>
                </div>
            </div>
        </div>

        <div v-if="receiptOrder" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 py-8">
            <div class="w-full max-w-3xl overflow-hidden rounded-[2rem] bg-white shadow-2xl">
                <div class="flex flex-col gap-3 border-b border-stone-200 bg-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm uppercase tracking-[0.28em] text-orange-500">Receipt Preview</p>
                        <h2 class="mt-1 text-xl font-semibold text-stone-900">{{ receiptOrder.order_number }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-stone-700 transition hover:bg-stone-50" @click="closeReceipt">
                            Close
                        </button>
                        <button type="button" class="rounded-2xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-400" @click="printReceipt">
                            Print receipt
                        </button>
                    </div>
                </div>
                <div class="bg-white p-5">
                    <Receipt :order="receiptOrder" :settings="settings" :format-currency="currency" :show-on-screen="true" />
                </div>
            </div>
        </div>

        <div v-if="showSuccessModal" class="fixed inset-0 z-[70] flex items-center justify-center bg-stone-950/70 px-4 backdrop-blur-sm">
            <div class="absolute inset-0 animate-fade-in" @click="closeSuccessModal"></div>
            <div class="relative w-full max-w-sm rounded-[2rem] border border-emerald-400/20 bg-white p-8 text-center shadow-[0_30px_80px_rgba(16,185,129,0.18)] animate-success-pop">
                <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-500 ring-8 ring-emerald-500/5">
                    <svg class="h-8 w-8 animate-success-check" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-500">Success</p>
                <h3 class="mt-3 text-2xl font-semibold text-stone-900">Done</h3>
                <p class="mt-3 text-sm text-stone-500">{{ successMessage }}</p>
                <button type="button" class="mt-7 w-full rounded-2xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-400" @click="closeSuccessModal">
                    Close
                </button>
            </div>
        </div>
    </div>
</template>

<style>
@keyframes success-pop {
    0% { opacity: 0; transform: translateY(18px) scale(0.92); }
    60% { opacity: 1; transform: translateY(-4px) scale(1.02); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}

@keyframes success-check {
    0% { opacity: 0; transform: scale(0.5) rotate(-12deg); }
    100% { opacity: 1; transform: scale(1) rotate(0deg); }
}

.animate-success-pop { animation: success-pop 0.34s cubic-bezier(0.16, 1, 0.3, 1) both; }
.animate-success-check { animation: success-check 0.28s ease-out 0.08s both; }
</style>
