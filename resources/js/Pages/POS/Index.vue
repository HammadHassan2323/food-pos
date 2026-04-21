<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Receipt from '../../Components/Receipt.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    deals: { type: Array, default: () => [] },
    tables: { type: Array, default: () => [] },
    activeOrders: { type: Array, default: () => [] },
    todayOrdersCount: { type: Number, default: 0 },
    settings: { type: Object, default: () => ({}) },
});

const page = usePage();
const activeCategory = ref('all');
const search = ref('');
const cart = ref([]);
const selectedMode = ref('takeaway');
const selectedTableId = ref('');
const selectedPriority = ref('normal');
const customerName = ref('');
const notes = ref('');
const printReceipt = ref(true);
const showCheckoutModal = ref(false);
const paymentMethod = ref('cash');
const cashReceived = ref('');
const isSubmitting = ref(false);
const successMessage = ref('');
const editingOrder = ref(null);
const latestReceipt = ref(page.props.flash?.success?.order ?? null);
const settlementModal = reactive({
    open: false,
    order: null,
    payment_method: 'cash',
});

const categoriesWithAll = computed(() => [{ id: 'all', name: 'All', slug: 'all' }, ...props.categories]);
const taxRate = computed(() => Number(props.settings?.tax_rate ?? 5));
const authUser = computed(() => page.props.auth?.user);

const filteredProducts = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.products.filter((product) => {
        const matchesCategory = activeCategory.value === 'all' || product.category?.slug === activeCategory.value;
        const matchesSearch = !term || product.name.toLowerCase().includes(term) || (product.description ?? '').toLowerCase().includes(term);
        return matchesCategory && matchesSearch;
    });
});

const filteredDeals = computed(() => {
    const term = search.value.trim().toLowerCase();
    return props.deals.filter((deal) => !term || deal.name.toLowerCase().includes(term) || (deal.description ?? '').toLowerCase().includes(term));
});

const activeTableMap = computed(() =>
    Object.fromEntries(props.activeOrders.filter((order) => order.table_id).map((order) => [order.table_id, order]))
);

const waiterRequestCount = computed(() => props.activeOrders.length);
const isEditingOrder = computed(() => Boolean(editingOrder.value));

const cartSubtotal = computed(() => cart.value.reduce((sum, item) => sum + item.price * item.quantity, 0));
const taxAmount = computed(() => Number((cartSubtotal.value * (taxRate.value / 100)).toFixed(2)));
const grandTotal = computed(() => Number((cartSubtotal.value + taxAmount.value).toFixed(2)));
const changeDue = computed(() => Number(Math.max(Number(cashReceived.value || 0) - grandTotal.value, 0).toFixed(2)));

const currency = (value) =>
    new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(value ?? 0);

const scrollToSection = (sectionId) => {
    const element = document.getElementById(sectionId);
    if (!element) return;

    element.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

const navigateSidebar = (section) => {
    switch (section) {
        case 'dashboard':
            scrollToSection('dashboard');
            break;
        case 'menu':
            scrollToSection('menu');
            break;
        case 'tables':
            scrollToSection('tables');
            break;
        case 'orders':
            scrollToSection('orders');
            break;
        case 'customers':
            scrollToSection('customer-name');
            break;
        case 'staff':
        case 'settings':
            if (authUser?.role === 'admin') {
                router.visit('/admin');
            }
            break;
        default:
            scrollToSection('dashboard');
    }
};

const addProductToCart = (product) => {
    if (product.stock_quantity < 1) return;

    const existing = cart.value.find((item) => item.type === 'product' && item.product_id === product.id);
    if (existing) {
        if (existing.quantity >= product.stock_quantity) return;
        existing.quantity += 1;
        return;
    }

    cart.value.push({
        key: `product-${product.id}`,
        type: 'product',
        product_id: product.id,
        deal_id: null,
        name: product.name,
        price: Number(product.price),
        image_path: product.image_path,
        note: '',
        maxQuantity: product.stock_quantity,
        quantity: 1,
    });
};

const addDealToCart = (deal) => {
    const existing = cart.value.find((item) => item.type === 'deal' && item.deal_id === deal.id);
    if (existing) {
        existing.quantity += 1;
        return;
    }

    cart.value.push({
        key: `deal-${deal.id}`,
        type: 'deal',
        product_id: null,
        deal_id: deal.id,
        name: deal.name,
        price: Number(deal.price),
        image_path: props.settings?.logo_path || null,
        note: '',
        maxQuantity: 999,
        quantity: 1,
    });
};

const updateQuantity = (key, nextQuantity) => {
    const item = cart.value.find((entry) => entry.key === key);
    if (!item) return;

    if (nextQuantity <= 0) {
        cart.value = cart.value.filter((entry) => entry.key !== key);
        return;
    }

    item.quantity = Math.min(nextQuantity, item.maxQuantity);
};

const resetCheckout = () => {
    showCheckoutModal.value = false;
    paymentMethod.value = 'cash';
    cashReceived.value = '';
    selectedPriority.value = 'normal';
    isSubmitting.value = false;
    editingOrder.value = null;
};

const prepareReceipt = () => {
    window.setTimeout(() => {
        if (printReceipt.value) window.print();
    }, 150);
};

const submitOrder = (status) => {
    if (!cart.value.length) return;
    if (selectedMode.value === 'dine_in' && !selectedTableId.value) return;

    isSubmitting.value = true;
    const isUpdate = Boolean(editingOrder.value);
    const route = isUpdate ? `/orders/${editingOrder.value.id}` : '/orders';
    const method = isUpdate ? 'put' : 'post';

    router[method](route, {
        items: cart.value.map((item) => ({
            type: item.type,
            product_id: item.product_id,
            deal_id: item.deal_id,
            name: item.name,
            note: item.note || null,
            quantity: item.quantity,
        })),
        payment_method: status === 'completed' ? paymentMethod.value : null,
        status,
        order_type: selectedMode.value,
        table_id: selectedMode.value === 'dine_in' ? Number(selectedTableId.value) : null,
        customer_name: customerName.value || null,
        notes: notes.value || null,
        priority: selectedPriority.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = [];
            customerName.value = '';
            selectedTableId.value = '';
            notes.value = '';
            successMessage.value = isUpdate ? 'Order updated successfully.' : status === 'completed' ? 'Order placed successfully.' : 'Dine-in table saved as unpaid.';
            resetCheckout();
            if (status === 'completed') prepareReceipt();
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
        onError: () => {
            isSubmitting.value = false;
        },
    });
};

const loadOrderForEdit = (order) => {
    editingOrder.value = order;
    selectedMode.value = order.order_type;
    selectedTableId.value = order.table_id ? String(order.table_id) : '';
    customerName.value = order.customer_name || '';
    notes.value = order.notes || '';
    paymentMethod.value = order.payment_method || 'cash';
    selectedPriority.value = order.priority || 'normal';
    cashReceived.value = order.payment_method === 'cash' ? Number(order.total_amount).toFixed(2) : '';
    cart.value = order.items.map((item) => ({
        key: `order-${order.id}-${item.id}`,
        type: item.item_type,
        product_id: item.product_id,
        deal_id: item.deal_id,
        name: item.item_name || item.product?.name || item.deal?.name,
        price: Number(item.unit_price),
        image_path: item.product?.image_path || props.settings?.logo_path || null,
        note: item.note || '',
        maxQuantity: 999,
        quantity: item.quantity,
    }));
    showCheckoutModal.value = true;
    window.setTimeout(() => document.getElementById('orders')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
};

const deleteOrder = (order) => {
    if (!window.confirm(`Delete order ${order.order_number}? This cannot be undone.`)) {
        return;
    }

    router.delete(`/orders/${order.id}`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (editingOrder.value?.id === order.id) {
                resetCheckout();
            }
            successMessage.value = 'Order deleted successfully.';
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
        onError: () => {
            isSubmitting.value = false;
        },
    });
};

const serveOrder = (order) => {
    if (!order || order.order_type !== 'takeaway') return;

    router.post(`/orders/${order.id}/serve`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            order.is_served = true;
            successMessage.value = 'Takeaway order marked as served.';
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
    });
};

const openSettlement = (order) => {
    settlementModal.open = true;
    settlementModal.order = order;
    settlementModal.payment_method = 'cash';
};

const settleOrder = () => {
    if (!settlementModal.order) return;

    router.post(`/orders/${settlementModal.order.id}/pay`, {
        payment_method: settlementModal.payment_method,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            settlementModal.open = false;
            settlementModal.order = null;
            successMessage.value = 'Table bill paid successfully.';
            prepareReceipt();
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
    });
};

watch(paymentMethod, (method) => {
    cashReceived.value = method === 'card' ? grandTotal.value.toFixed(2) : '';
});

watch(selectedMode, (mode) => {
    if (mode === 'dine_in' && !selectedTableId.value) {
        selectedTableId.value = '';
    }
});

watch(
    () => page.props.flash?.success,
    (success) => {
        if (success?.order) {
            latestReceipt.value = success.order;
        }
    },
    { deep: true, immediate: true }
);
</script>

<template>
    <div>
        <div class="no-print min-h-screen bg-stone-100 text-stone-900">
            <div class="mx-auto grid min-h-screen max-w-[1800px] grid-cols-1 xl:grid-cols-[minmax(0,1fr)_420px] gap-4">
                <main class="flex min-h-screen flex-col bg-gradient-to-br from-white via-orange-50/50 to-stone-100">
                    <div class="border-b border-stone-200 bg-white/90 px-5 py-4 backdrop-blur md:px-8">
                        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                            <div>
                                <p class="text-sm font-medium uppercase tracking-[0.28em] text-orange-500">Fast Food POS</p>
                                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-stone-900">{{ settings?.site_name || 'Restaurant Dashboard' }}</h1>
                                <p class="mt-2 text-sm text-stone-500">Track takeaway orders, dine-in tables, and pending bills from one screen.</p>
                            </div>

                            <div class="flex flex-col gap-3 md:flex-row">
                                <label class="relative block min-w-[280px]">
                                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-stone-400">Search</span>
                                    <input v-model="search" type="text" placeholder="Search menu items..." class="w-full rounded-2xl border border-stone-200 bg-stone-50 py-3 pl-20 pr-4 text-sm outline-none transition focus:border-orange-300 focus:bg-white">
                                </label>

                                <div class="flex gap-2">
                                    <button type="button" class="rounded-2xl px-4 py-3 text-sm font-semibold transition" :class="selectedMode === 'takeaway' ? 'bg-orange-500 text-white' : 'border border-stone-200 bg-white text-stone-700'" @click="selectedMode = 'takeaway'">Takeaway</button>
                                    <button type="button" class="rounded-2xl px-4 py-3 text-sm font-semibold transition" :class="selectedMode === 'dine_in' ? 'bg-orange-500 text-white' : 'border border-stone-200 bg-white text-stone-700'" @click="selectedMode = 'dine_in'">Dine In</button>
                                    <a v-if="authUser?.role === 'admin'" href="/admin" class="rounded-2xl bg-stone-950 px-4 py-3 text-sm font-semibold text-white">Admin</a>
                                    <button type="button" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-stone-700" @click="router.post('/logout')">Logout</button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex gap-3 overflow-x-auto pb-1">
                            <button
                                v-for="category in categoriesWithAll"
                                :key="category.id"
                                type="button"
                                @click="activeCategory = category.slug"
                                class="shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition"
                                :class="activeCategory === category.slug ? 'border-orange-500 bg-orange-500 text-white shadow-lg shadow-orange-500/20' : 'border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-500'"
                            >
                                {{ category.name }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Today Orders</p>
                            <p class="mt-3 text-3xl font-semibold text-stone-900">{{ todayOrdersCount }}</p>
                        </div>
                        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-sm uppercase tracking-[0.3em] text-stone-400">New Reservations</p>
                            <p class="mt-3 text-3xl font-semibold text-stone-900">0</p>
                        </div>
                        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-sm uppercase tracking-[0.3em] text-stone-400">New Waiter Request</p>
                            <p class="mt-3 text-3xl font-semibold text-stone-900">{{ waiterRequestCount }}</p>
                        </div>
                        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-sm uppercase tracking-[0.3em] text-stone-400">Menu Items</p>
                            <p class="mt-3 text-3xl font-semibold text-stone-900">{{ filteredProducts.length + filteredDeals.length }}</p>
                        </div>
                    </div>

                    <section id="menu" class="flex-1 overflow-y-auto px-5 py-5 md:px-8 md:py-6">
                        <div id="dashboard" class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(290px,0.9fr)]">
                            <div>
                                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                                    <article
                                        v-for="product in filteredProducts"
                                        :key="product.id"
                                        class="group overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl"
                                    >
                                        <button type="button" class="flex h-full w-full flex-col text-left" @click="addProductToCart(product)">
                                            <div class="relative aspect-[4/3] overflow-hidden bg-stone-100">
                                                <img :src="product.image_path || 'https://placehold.co/640x480/f5f5f4/f97316?text=POS'" :alt="product.name" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                                <span class="absolute right-3 top-3 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-stone-700 shadow">{{ currency(product.price) }}</span>
                                            </div>
                                            <div class="flex flex-1 flex-col px-4 py-4">
                                                <h2 class="text-base font-semibold text-stone-900">{{ product.name }}</h2>
                                                <p class="mt-1 line-clamp-2 text-sm text-stone-500">{{ product.description || 'Freshly prepared and ready to serve.' }}</p>
                                                <div class="mt-4 flex items-center justify-between">
                                                    <span class="text-xs font-medium uppercase tracking-[0.2em] text-stone-400">Stock {{ product.stock_quantity }}</span>
                                                    <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="product.stock_quantity > 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-500'">
                                                        {{ product.stock_quantity > 0 ? 'Available' : 'Sold Out' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                    </article>
                                </div>

                                <div v-if="filteredProducts.length === 0" class="mt-4 flex min-h-[220px] items-center justify-center rounded-3xl border border-dashed border-stone-300 bg-white/80 text-center">
                                    <div>
                                        <h2 class="text-xl font-semibold text-stone-700">No matching products</h2>
                                        <p class="mt-2 text-sm text-stone-500">Try another category or adjust the search term.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-[2rem] border border-stone-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm uppercase tracking-[0.3em] text-orange-500">Special Deals</p>
                                        <h2 class="mt-1 text-xl font-semibold">Bundle Offers</h2>
                                    </div>
                                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-500">{{ filteredDeals.length }} deals</span>
                                </div>

                                <div class="mt-4 space-y-3">
                                    <article v-for="deal in filteredDeals" :key="deal.id" class="rounded-3xl bg-stone-950 p-4 text-white">
                                        <p class="text-xs uppercase tracking-[0.25em] text-orange-400">Deal</p>
                                        <h3 class="mt-2 text-lg font-semibold">{{ deal.name }}</h3>
                                        <p class="mt-1 text-sm text-stone-300">{{ deal.description }}</p>
                                        <p class="mt-2 text-xs text-stone-400">{{ deal.items.map((item) => `${item.quantity}x ${item.product?.name}`).join(', ') }}</p>
                                        <div class="mt-4 flex items-center justify-between">
                                            <p class="text-lg font-semibold text-emerald-400">{{ currency(deal.price) }}</p>
                                            <button type="button" class="rounded-2xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white" @click="addDealToCart(deal)">Add Deal</button>
                                        </div>
                                    </article>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>
                <aside id="orders" class="flex min-h-screen flex-col bg-stone-950 text-stone-100">
                    <div class="border-b border-white/10 px-5 py-5 md:px-6">
                        <p class="text-sm uppercase tracking-[0.3em] text-orange-400">Order Control</p>
                        <h2 class="mt-2 text-2xl font-semibold text-white">{{ selectedMode === 'dine_in' ? 'Dine-In Session' : 'Active Cart' }}</h2>
                        <p class="mt-2 text-sm text-stone-400">{{ cart.length }} item{{ cart.length === 1 ? '' : 's' }} in cart</p>
                    </div>

                    <div class="space-y-4 border-b border-white/10 px-5 py-5 md:px-6">
                        <div v-if="isEditingOrder" class="rounded-3xl border border-orange-400 bg-orange-50 px-4 py-3 text-orange-700">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span>Editing {{ editingOrder.order_number }}. Save changes to update the original order.</span>
                                <button type="button" class="rounded-full border border-orange-300 bg-white px-3 py-1 text-xs font-semibold text-orange-700" @click="resetCheckout">Cancel</button>
                            </div>
                        </div>

                        <div v-if="selectedMode === 'dine_in'" class="grid gap-3" id="tables">
                            <select v-model="selectedTableId" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm outline-none" :class="selectedTableId ? 'text-stone-900' : 'text-stone-500'">
                                <option value="" disabled selected>Select table</option>
                                <option v-for="table in tables" :key="table.id" :value="String(table.id)">
                                    {{ table.name }}{{ activeTableMap[table.id] ? ' • Occupied' : '' }}
                                </option>
                            </select>
                            <input id="customer-name" v-model="customerName" type="text" placeholder="Customer name (optional)" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white placeholder:text-stone-500 outline-none">
                            <textarea v-model="notes" placeholder="Table notes (optional)" class="min-h-20 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white placeholder:text-stone-500 outline-none"></textarea>
                        </div>

                        <div class="rounded-3xl border border-white/10 bg-white/5 p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-white">Live Tables</p>
                                <span class="text-xs uppercase tracking-[0.22em] text-stone-500">{{ activeOrders.length }} open</span>
                            </div>
                            <div class="mt-3 space-y-3">
                                <article v-for="order in activeOrders" :key="order.id" class="rounded-2xl bg-stone-900 p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-white">{{ order.table?.name || 'No Table' }}</p>
                                            <p class="text-sm text-stone-400">{{ order.customer_name || 'Walk-in guest' }}</p>
                                            <p class="mt-2 text-xs text-stone-500">{{ order.items.map((item) => `${item.quantity}x ${item.item_name || item.product?.name || item.deal?.name}`).join(', ') }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-semibold text-orange-400">{{ currency(order.total_amount) }}</p>
                                            <button type="button" class="mt-2 rounded-2xl bg-emerald-500 px-3 py-2 text-xs font-semibold text-white" @click="openSettlement(order)">Settle</button>
                                        </div>
                                    </div>
                                </article>
                                <p v-if="activeOrders.length === 0" class="text-sm text-stone-500">No occupied tables right now.</p>
                            </div>
                        </div>

                        <div class="rounded-3xl border border-white/10 bg-white/5 p-4">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-sm font-semibold text-white">Recent Orders</p>
                                    <p class="text-xs text-stone-400">Recent order activity is now on a dedicated page.</p>
                                </div>
                                <button type="button" class="rounded-2xl border border-orange-500 bg-orange-500/10 px-3 py-2 text-xs font-semibold text-orange-300 transition hover:bg-orange-500/20" @click="router.visit('/orders/recent')">
                                    View recent orders
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 space-y-3 overflow-y-auto px-5 py-5 md:px-6">
                        <div v-if="!cart.length" class="rounded-3xl border border-dashed border-white/10 bg-white/5 px-5 py-12 text-center">
                            <p class="text-base font-medium text-stone-200">Your cart is empty</p>
                            <p class="mt-2 text-sm text-stone-400">Tap products or deals to begin a new order.</p>
                        </div>

                        <article v-for="item in cart" :key="item.key" class="rounded-3xl border border-white/10 bg-white/5 p-4">
                            <div class="flex items-start gap-3">
                                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-stone-900 text-xs font-semibold uppercase tracking-[0.2em] text-orange-400">
                                    {{ item.type }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 class="truncate font-semibold text-white">{{ item.name }}</h3>
                                            <p class="mt-1 text-sm text-stone-400">{{ currency(item.price) }}</p>
                                        </div>
                                        <button type="button" class="text-sm text-stone-400 transition hover:text-rose-400" @click="updateQuantity(item.key, 0)">Remove</button>
                                    </div>

                                    <input v-model="item.note" type="text" placeholder="Add item note" class="mt-3 w-full rounded-2xl border border-white/10 bg-stone-950 px-3 py-2 text-sm text-white placeholder:text-stone-500 outline-none">

                                    <div class="mt-4 flex items-center justify-between">
                                        <div class="flex items-center rounded-full border border-white/10 bg-stone-900">
                                            <button type="button" class="px-3 py-1.5 text-lg text-stone-300 transition hover:text-white" @click="updateQuantity(item.key, item.quantity - 1)">-</button>
                                            <span class="min-w-10 text-center text-sm font-semibold">{{ item.quantity }}</span>
                                            <button type="button" class="px-3 py-1.5 text-lg text-stone-300 transition hover:text-white" @click="updateQuantity(item.key, item.quantity + 1)">+</button>
                                        </div>
                                        <p class="font-semibold text-orange-400">{{ currency(item.price * item.quantity) }}</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="border-t border-white/10 bg-stone-900/70 px-5 py-5 md:px-6">
                        <label class="mb-4 flex items-center justify-between rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                            <span class="text-sm font-medium text-stone-200">Print Receipt</span>
                            <button type="button" class="relative inline-flex h-7 w-14 items-center rounded-full transition" :class="printReceipt ? 'bg-orange-500' : 'bg-stone-700'" @click="printReceipt = !printReceipt">
                                <span class="inline-block h-5 w-5 rounded-full bg-white transition" :class="printReceipt ? 'translate-x-8' : 'translate-x-1'" />
                            </button>
                        </label>

                        <div class="space-y-3 text-sm">
                            <div class="flex items-center justify-between text-stone-400"><span>Subtotal</span><span>{{ currency(cartSubtotal) }}</span></div>
                            <div class="flex items-center justify-between text-stone-400"><span>Tax ({{ taxRate }}%)</span><span>{{ currency(taxAmount) }}</span></div>
                            <div class="flex items-center justify-between border-t border-white/10 pt-3 text-lg font-semibold text-white"><span>Total</span><span>{{ currency(grandTotal) }}</span></div>
                        </div>

                        <button type="button" class="mt-5 w-full rounded-2xl bg-emerald-500 px-4 py-3 text-base font-semibold text-white transition hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-50" :disabled="cart.length === 0" @click="showCheckoutModal = true">
                            {{ isEditingOrder ? 'Update Order' : selectedMode === 'dine_in' ? 'Review Dine-In Order' : 'Pay Now' }}
                        </button>
                    </div>
                </aside>
            </div>
        </div>

        <div v-if="showCheckoutModal" class="no-print fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm uppercase tracking-[0.3em] text-orange-500">Checkout</p>
                        <h2 class="mt-2 text-2xl font-semibold text-stone-900">{{ isEditingOrder ? 'Update Order' : (selectedMode === 'dine_in' ? 'Confirm Table Order' : 'Confirm Payment') }}</h2>
                    </div>
                    <button type="button" class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-500 transition hover:bg-stone-200" @click="resetCheckout">Close</button>
                </div>

                <div class="mt-6 grid gap-4">
                    <div v-if="selectedMode === 'dine_in'" class="rounded-3xl bg-orange-50 p-4 text-sm text-stone-700">
                        <p class="font-semibold">Table assignment</p>
                        <p class="mt-1">{{ tables.find((table) => String(table.id) === String(selectedTableId))?.name || 'No table selected' }}</p>
                    </div>

                    <label class="grid gap-2">
                        <span class="text-sm font-medium text-stone-700">Priority</span>
                        <select v-model="selectedPriority" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 outline-none transition focus:border-orange-300">
                            <option value="high">High</option>
                            <option value="normal">Normal</option>
                            <option value="low">Low</option>
                        </select>
                    </label>

                    <label class="grid gap-2">
                        <span class="text-sm font-medium text-stone-700">Payment Method</span>
                        <select v-model="paymentMethod" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 outline-none transition focus:border-orange-300">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                        </select>
                    </label>

                    <label class="grid gap-2">
                        <span class="text-sm font-medium text-stone-700">Cash Received</span>
                        <input v-model="cashReceived" type="number" min="0" step="0.01" :disabled="paymentMethod === 'card'" class="rounded-2xl border border-stone-200 bg-white px-4 py-3 outline-none transition focus:border-orange-300 disabled:bg-stone-100">
                    </label>

                    <div class="rounded-3xl bg-stone-50 p-4">
                        <div class="flex items-center justify-between text-sm text-stone-500"><span>Total Due</span><span>{{ currency(grandTotal) }}</span></div>
                        <div class="mt-3 flex items-center justify-between text-lg font-semibold text-emerald-600"><span>Change</span><span>{{ currency(changeDue) }}</span></div>
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        <button type="button" class="rounded-2xl bg-orange-500 px-4 py-3 text-base font-semibold text-white transition hover:bg-orange-400 disabled:cursor-not-allowed disabled:opacity-50" :disabled="isSubmitting || (paymentMethod === 'cash' && Number(cashReceived || 0) < grandTotal)" @click="submitOrder('completed')">
                            {{ isSubmitting ? 'Processing...' : isEditingOrder ? 'Update Order' : 'Pay Now' }}
                        </button>
                        <button v-if="selectedMode === 'dine_in'" type="button" class="rounded-2xl border border-stone-200 px-4 py-3 text-base font-semibold text-stone-700 transition hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-50" :disabled="isSubmitting || !selectedTableId" @click="submitOrder('pending')">
                            Save Unpaid
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="settlementModal.open" class="no-print fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-[2rem] bg-white p-6 shadow-2xl">
                <p class="text-sm uppercase tracking-[0.3em] text-emerald-500">Settle Table</p>
                <h2 class="mt-2 text-2xl font-semibold text-stone-900">{{ settlementModal.order?.table?.name }}</h2>
                <p class="mt-2 text-sm text-stone-500">Collect payment before the customer leaves.</p>
                <div class="mt-5 rounded-3xl bg-stone-50 p-4">
                    <div class="flex items-center justify-between text-sm text-stone-500"><span>Total</span><span>{{ currency(settlementModal.order?.total_amount) }}</span></div>
                </div>
                <select v-model="settlementModal.payment_method" class="mt-4 w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                </select>
                <div class="mt-4 flex gap-3">
                    <button type="button" class="flex-1 rounded-2xl bg-emerald-500 px-4 py-3 font-semibold text-white" @click="settleOrder">Confirm Payment</button>
                    <button type="button" class="flex-1 rounded-2xl border border-stone-200 px-4 py-3 font-semibold text-stone-700" @click="settlementModal.open = false">Cancel</button>
                </div>
            </div>
        </div>

        <div v-if="successMessage" class="no-print fixed bottom-5 left-1/2 z-40 -translate-x-1/2 rounded-full bg-stone-950 px-5 py-3 text-sm font-medium text-white shadow-2xl">
            {{ successMessage }}
        </div>

        <Receipt :order="latestReceipt" :settings="settings" :format-currency="currency" />
    </div>
</template>
