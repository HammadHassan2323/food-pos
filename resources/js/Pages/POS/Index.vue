<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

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
const errorMessage = ref('');
const editingOrder = ref(null);
const sidebarOpen = ref(true);
const cartOpen = ref(false);
const barcodeInput = ref('');
const settlementModal = reactive({
    open: false,
    order: null,
    payment_method: 'cash',
});
const pendingPrintWindow = ref(null);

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

const showError = (message) => {
    errorMessage.value = message;
    window.setTimeout(() => {
        errorMessage.value = '';
    }, 4500);
};

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');

const openPrintWindow = () => {
    if (!printReceipt.value || typeof window === 'undefined') {
        return null;
    }

    const printWindow = window.open('', '_blank', 'width=420,height=720');
    if (!printWindow) {
        successMessage.value = 'Order saved, but the print window was blocked.';
        window.setTimeout(() => {
            successMessage.value = '';
        }, 3000);
        return null;
    }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Preparing Receipt</title>
            <style>
                body { font-family: 'Courier New', monospace; padding: 24px; text-align: center; color: #444; }
            </style>
        </head>
        <body>Preparing receipt...</body>
        </html>
    `);
    printWindow.document.close();

    return printWindow;
};

const printOrderReceipt = (order, printWindow = null) => {
    if (!order || typeof window === 'undefined') return;

    const targetWindow = printWindow && !printWindow.closed
        ? printWindow
        : window.open('', '_blank', 'width=420,height=720');

    if (!targetWindow) {
        successMessage.value = 'Order saved, but the print window was blocked.';
        window.setTimeout(() => {
            successMessage.value = '';
        }, 3000);
        return;
    }

    const settings = props.settings || {};
    const createdAt = order.created_at ? new Date(order.created_at) : new Date();
    const itemsHtml = (order.items || []).map((item) => `
        <tr>
            <td style="padding:8px 6px 8px 0;border-bottom:1px dashed #d6d3d1;">
                <div>${escapeHtml(item.item_name || item.product?.name || item.deal?.name || '')}</div>
                ${item.note ? `<div style="font-size:10px;color:#78716c;margin-top:2px;">${escapeHtml(item.note)}</div>` : ''}
            </td>
            <td style="padding:8px 4px;border-bottom:1px dashed #d6d3d1;text-align:center;">${escapeHtml(item.quantity)}</td>
            <td style="padding:8px 0 8px 4px;border-bottom:1px dashed #d6d3d1;text-align:right;">${escapeHtml(currency(item.subtotal))}</td>
        </tr>
    `).join('');

    const receiptHtml = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt - ${escapeHtml(order.order_number || `ORD-${order.id}`)}</title>
            <style>
                * { box-sizing: border-box; }
                @page { size: auto; margin: 12mm; }
                html, body { width: 100%; min-height: 100%; }
                body { margin: 0; padding: 0; font-family: 'Courier New', monospace; font-size: 13px; line-height: 1.35; color: #111827; background: #ffffff; }
                .page { width: 100%; display: flex; justify-content: center; }
                .receipt { width: 68mm; margin: 0 auto; }
                .center { text-align: center; }
                .muted { color: #6b7280; }
                .divider { border-top: 1px dashed #9ca3af; margin: 10px 0; }
                table { width: 100%; border-collapse: collapse; }
                .totals td { padding: 4px 0; }
                .grand td { font-size: 16px; font-weight: bold; padding-top: 8px; }
                .logo { width: 52px; height: 52px; object-fit: cover; margin: 0 auto 8px; display: block; border-radius: 8px; }
                .meta td { padding: 2px 0; vertical-align: top; }
                .items th { font-size: 12px; padding-bottom: 6px; }
                .items td { font-size: 13px; }
                .footer-note { font-size: 10px; margin-top: 6px; }
                .barcode-wrap { margin-top: 12px; text-align: center; }
                .barcode-text { font-size: 11px; letter-spacing: 0.08em; margin-top: 4px; }
                @media print {
                    html, body { width: 100%; }
                    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            </style>
        </head>
        <body>
            <div class="page">
            <div class="receipt">
                <div class="center">
                    ${settings.logo_path ? `<img src="${escapeHtml(settings.logo_path)}" alt="Logo" class="logo">` : ''}
                    <div style="font-size:20px;font-weight:bold;text-transform:uppercase;letter-spacing:0.04em;">${escapeHtml(settings.site_name || 'Restaurant')}</div>
                    ${settings.address ? `<div>${escapeHtml(settings.address)}</div>` : ''}
                    ${settings.phone_primary ? `<div>${escapeHtml(settings.phone_primary)}</div>` : ''}
                    ${settings.phone_secondary ? `<div>${escapeHtml(settings.phone_secondary)}</div>` : ''}
                </div>

                <div class="divider"></div>

                <table class="meta">
                    <tr><td>Token #</td><td style="text-align:right;">${escapeHtml(order.daily_token || '-')}</td></tr>
                    <tr><td>Order #</td><td style="text-align:right;">${escapeHtml(order.order_number || `ORD-${order.id}`)}</td></tr>
                    <tr><td>Date</td><td style="text-align:right;">${escapeHtml(createdAt.toLocaleDateString('en-PK'))}</td></tr>
                    <tr><td>Time</td><td style="text-align:right;">${escapeHtml(createdAt.toLocaleTimeString('en-PK', { hour: 'numeric', minute: '2-digit' }))}</td></tr>
                    <tr><td>Type</td><td style="text-align:right;">${escapeHtml(order.order_type === 'dine_in' ? (order.table?.name || 'Dine-in') : 'Takeaway')}</td></tr>
                    <tr><td>Status</td><td style="text-align:right;">${escapeHtml(order.status === 'completed' ? 'Paid' : 'Unpaid')}</td></tr>
                </table>

                <div class="divider"></div>

                <table class="items">
                    <thead>
                        <tr>
                            <th style="text-align:left;">Item</th>
                            <th style="text-align:center;">Qty</th>
                            <th style="text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>

                <div class="divider"></div>

                <table class="totals">
                    <tr><td>Subtotal</td><td style="text-align:right;">${escapeHtml(currency(order.subtotal_amount))}</td></tr>
                    <tr><td>Tax</td><td style="text-align:right;">${escapeHtml(currency(order.tax_amount))}</td></tr>
                    <tr class="grand"><td>Grand Total</td><td style="text-align:right;">${escapeHtml(currency(order.total_amount))}</td></tr>
                </table>

                <div class="divider"></div>

                <div class="center muted" style="font-size:10px; letter-spacing:0.12em; text-transform:uppercase;">
                    ${escapeHtml(settings.receipt_footer_message || 'Thank you')}
                </div>
                <div class="center muted footer-note">
                    Complaints: ${escapeHtml(settings.phone_primary || '')}
                </div>
                <div class="barcode-wrap">
                    <svg id="receipt-barcode"></svg>
                    <div class="barcode-text">${escapeHtml(order.order_number || `ORD-${order.id}`)}</div>
                </div>
            </div>
            </div>
        </body>
        </html>
    `;

    targetWindow.document.open();
    targetWindow.document.write(receiptHtml);
    targetWindow.document.close();

    const barcodeElement = targetWindow.document.getElementById('receipt-barcode');
    if (barcodeElement && typeof window !== 'undefined' && window.JsBarcode) {
        try {
            window.JsBarcode(barcodeElement, order.order_number || `ORD-${order.id}`, {
                format: 'CODE128',
                width: 1.6,
                height: 42,
                displayValue: false,
                margin: 0,
            });
        } catch (error) {
            console.error('Receipt barcode generation failed:', error);
        }
    }

    targetWindow.focus();
    window.setTimeout(() => {
        targetWindow.print();
    }, 250);
};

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

const submitOrder = (status) => {
    if (!cart.value.length) {
        showError('Your cart is empty. Add at least one product or deal before placing the order.');
        return;
    }

    if (selectedMode.value === 'dine_in' && !selectedTableId.value) {
        showError('Please select a dining table first. Choose a table from the right sidebar, then try again.');
        return;
    }

    if (status === 'completed' && paymentMethod.value === 'cash' && Number(cashReceived.value || 0) < grandTotal.value) {
        showError('Cash received is less than the total amount. Enter enough cash or switch to card.');
        return;
    }

    isSubmitting.value = true;
    pendingPrintWindow.value = status === 'completed' ? openPrintWindow() : null;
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
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
        onError: (errors) => {
            if (pendingPrintWindow.value && !pendingPrintWindow.value.closed) {
                pendingPrintWindow.value.close();
            }
            pendingPrintWindow.value = null;
            isSubmitting.value = false;

            const firstError = errors?.table_id
                || errors?.items
                || errors?.payment_method
                || errors?.status
                || errors?.customer_name
                || errors?.notes
                || 'Something is missing or invalid. Please review the checkout details and try again.';

            showError(Array.isArray(firstError) ? firstError[0] : firstError);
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

    pendingPrintWindow.value = openPrintWindow();
    router.post(`/orders/${settlementModal.order.id}/pay`, {
        payment_method: settlementModal.payment_method,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            settlementModal.open = false;
            settlementModal.order = null;
            successMessage.value = 'Table bill paid successfully.';
            window.setTimeout(() => {
                successMessage.value = '';
            }, 3000);
        },
        onError: () => {
            if (pendingPrintWindow.value && !pendingPrintWindow.value.closed) {
                pendingPrintWindow.value.close();
            }
            pendingPrintWindow.value = null;
        },
    });
};

const onBarcodeInput = (event) => {
    barcodeInput.value = event.target.value;
    if (barcodeInput.value.trim().length > 5) {
        handleBarcodeScan();
    }
};

const handleBarcodeScan = () => {
    const code = String(barcodeInput.value ?? '').trim();
    if (!code) return;

    window.axios.post(`/orders/scan/${encodeURIComponent(code)}`)
        .then(({ data }) => {
            const scannedOrder = data?.order ?? null;
            settlementModal.order = scannedOrder;
            settlementModal.open = Boolean(scannedOrder);
            barcodeInput.value = '';
            successMessage.value = scannedOrder
                ? `Loaded table ${scannedOrder.table?.name || scannedOrder.order_number || 'order'}`
                : 'Order loaded.';
            setTimeout(() => successMessage.value = '', 2000);
        })
        .catch((error) => {
            successMessage.value = error?.response?.data?.error || 'Invalid barcode';
            setTimeout(() => successMessage.value = '', 3000);
            barcodeInput.value = '';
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
        if (success?.order && pendingPrintWindow.value) {
            printOrderReceipt(success.order, pendingPrintWindow.value);
            pendingPrintWindow.value = null;
        }
    },
    { deep: true }
);
</script>

<template>
    <div class="no-print min-h-screen bg-slate-950 text-slate-300 font-sans selection:bg-indigo-500/30 overflow-hidden flex">
        
        <!-- Left Sidebar (Categories) -->
        <aside :class="['w-24 md:w-64 flex-shrink-0 bg-slate-900/40 backdrop-blur-2xl border-r border-slate-800/60 flex flex-col transition-all z-20', sidebarOpen ? 'translate-x-0' : '-translate-x-full absolute md:relative md:translate-x-0']">
            <div class="h-20 flex items-center justify-center md:justify-start md:px-6 border-b border-slate-800/60">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-bold text-xl shadow-[0_0_15px_rgba(99,102,241,0.5)]">
                    F
                </div>
                <div class="ml-3 hidden md:block">
                    <h1 class="text-white font-heading font-bold text-lg leading-tight tracking-wide">Fast<span class="text-indigo-400">POS</span></h1>
                </div>
            </div>
            
            <div class="flex-1 overflow-y-auto py-6 px-3 custom-scrollbar">
                <div class="space-y-2">
                    <button
                        v-for="category in categoriesWithAll"
                        :key="category.id"
                        type="button"
                        @click="activeCategory = category.slug"
                        class="w-full flex items-center md:px-4 py-3 rounded-2xl transition-all duration-300 group"
                        :class="activeCategory === category.slug ? 'bg-indigo-500/10 text-indigo-400 shadow-[inset_0_1px_1px_rgba(255,255,255,0.05)] border border-indigo-500/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'"
                    >
                        <div class="w-10 h-10 mx-auto md:mx-0 rounded-xl flex items-center justify-center transition-colors" :class="activeCategory === category.slug ? 'bg-indigo-500/20 text-indigo-400' : 'bg-slate-800/50 group-hover:bg-slate-700/50'">
                            <span class="text-sm font-bold">{{ category.name.charAt(0) }}</span>
                        </div>
                        <span class="ml-3 font-medium hidden md:block">{{ category.name }}</span>
                    </button>
                </div>
            </div>

            <div class="p-4 border-t border-slate-800/60 space-y-3">
                <a v-if="authUser?.role === 'admin'" href="/admin" class="flex items-center justify-center w-full py-3 rounded-xl bg-slate-800/50 hover:bg-slate-700/50 text-white font-medium transition-colors border border-slate-700/50">
                    <span class="hidden md:inline">Admin Panel</span>
                    <span class="md:hidden">🛡️</span>
                </a>
                <button @click="router.post('/logout')" class="flex items-center justify-center w-full py-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-medium transition-colors border border-rose-500/20">
                    <span class="hidden md:inline">Logout</span>
                    <span class="md:hidden">🚪</span>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col relative z-10 overflow-hidden">
            <!-- Top Header -->
            <header class="h-20 px-6 md:px-10 flex items-center justify-between border-b border-slate-800/60 bg-slate-900/20 backdrop-blur-md z-10">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="md:hidden p-2 rounded-lg bg-slate-800 text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                    <div>
                        <h2 class="text-2xl font-heading font-semibold text-white tracking-tight animate-fade-in">{{ settings?.site_name || 'Terminal' }}</h2>
                        <p class="text-xs font-medium uppercase tracking-widest text-slate-500 mt-0.5">{{ new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' }) }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="relative hidden sm:block">
                        <input v-model="search" type="text" placeholder="Search menu..." class="glass-input pl-10 pr-4 py-2.5 rounded-2xl w-64 text-sm">
                        <svg class="w-4 h-4 absolute left-4 top-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <div class="flex bg-slate-900 p-1 rounded-2xl border border-slate-800 shadow-inner">
                        <button type="button" @click="selectedMode = 'takeaway'" class="px-5 py-2 rounded-xl text-sm font-semibold transition-all duration-300" :class="selectedMode === 'takeaway' ? 'bg-indigo-500 text-white shadow-md' : 'text-slate-400 hover:text-white'">Takeaway</button>
                        <button type="button" @click="selectedMode = 'dine_in'" class="px-5 py-2 rounded-xl text-sm font-semibold transition-all duration-300" :class="selectedMode === 'dine_in' ? 'bg-indigo-500 text-white shadow-md' : 'text-slate-400 hover:text-white'">Dine In</button>
                    </div>
                </div>
            </header>

            <!-- Stats Bar -->
            <div class="px-6 md:px-10 py-6 grid grid-cols-2 md:grid-cols-4 gap-4 animate-fade-in delay-100 z-0">
                <div class="glass-panel-dark rounded-2xl p-4 flex items-center gap-4 justify-between">
                    <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-full bg-indigo-500/20 flex items-center justify-center text-indigo-400"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg></div>
                    <div><p class="text-xs uppercase tracking-widest text-slate-500">Today</p><p class="text-xl font-bold text-white">{{ todayOrdersCount }}</p></div>
                    </div>
                    <button
                        type="button"
                        class="shrink-0 rounded-xl border border-slate-700 bg-slate-900/70 px-3 py-2 text-xs font-semibold text-white transition hover:border-indigo-500/40 hover:bg-indigo-500/10 hover:text-indigo-300"
                        @click="router.visit('/orders/recent')"
                    >
                        Recent Orders
                    </button>
                </div>
                <div class="glass-panel-dark rounded-2xl p-4 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                    <div><p class="text-xs uppercase tracking-widest text-slate-500">Waiters</p><p class="text-xl font-bold text-white">{{ waiterRequestCount }}</p></div>
                </div>
            </div>

            <!-- Product Grid -->
            <div class="flex-1 overflow-y-auto px-6 md:px-10 pb-10 custom-scrollbar z-0 relative">
                
                <div v-if="filteredDeals.length > 0 && activeCategory === 'all'" class="mb-8 animate-slide-up">
                    <h3 class="text-lg font-heading font-semibold text-white mb-4 flex items-center gap-2"><span class="w-2 h-6 rounded-full bg-violet-500"></span> Special Deals</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        <div v-for="deal in filteredDeals" :key="deal.id" class="glass-panel-dark rounded-[2rem] p-5 border border-violet-500/30 relative overflow-hidden group">
                            <div class="absolute -right-6 -top-6 w-32 h-32 bg-violet-500/20 blur-3xl rounded-full"></div>
                            <h4 class="text-xl font-bold text-white relative z-10">{{ deal.name }}</h4>
                            <p class="text-sm text-slate-400 mt-2 h-10 line-clamp-2 relative z-10">{{ deal.description }}</p>
                            <p class="text-xs text-violet-400 mt-3 relative z-10 font-medium">{{ deal.items.map((i) => `${i.quantity}x ${i.product?.name}`).join(' • ') }}</p>
                            <div class="mt-5 flex items-center justify-between relative z-10">
                                <span class="text-2xl font-bold text-white">{{ currency(deal.price) }}</span>
                                <button @click="addDealToCart(deal)" class="btn-glow bg-violet-600 text-white px-5 py-2.5 rounded-xl font-semibold shadow-lg shadow-violet-600/30">Add to Cart</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-6 pb-24 animate-slide-up delay-200">
                    <div v-for="product in filteredProducts" :key="product.id" class="glass-panel-dark rounded-[2rem] border border-slate-800/60 p-2 flex flex-col group transition-all duration-300 hover:border-indigo-500/50 hover:bg-slate-800/40 hover:-translate-y-1">
                        <div class="relative w-full pt-[100%] rounded-[1.5rem] overflow-hidden bg-slate-900 cursor-pointer" @click="addProductToCart(product)">
                            <img :src="product.image_path || 'https://placehold.co/400x400/0f172a/6366f1?text=POS'" :alt="product.name" class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 group-hover:scale-110 opacity-90 group-hover:opacity-100">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>
                            <span class="absolute top-3 right-3 glass-panel px-3 py-1.5 rounded-full text-xs font-bold text-white shadow-lg backdrop-blur-md">{{ currency(product.price) }}</span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col cursor-pointer" @click="addProductToCart(product)">
                            <h3 class="text-sm md:text-base font-semibold text-white leading-tight">{{ product.name }}</h3>
                            <div class="mt-auto pt-3 flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Stock {{ product.stock_quantity }}</span>
                                <div class="w-6 h-6 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="filteredProducts.length === 0" class="flex flex-col items-center justify-center py-20 animate-fade-in">
                    <div class="w-24 h-24 rounded-full bg-slate-900 flex items-center justify-center border border-slate-800 mb-6">
                        <svg class="w-10 h-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <h3 class="text-xl font-heading font-semibold text-white">No items found</h3>
                    <p class="text-slate-500 mt-2">Try adjusting your search or category filter.</p>
                </div>
            </div>
        </main>

        <!-- Right Sidebar (Order/Cart) -->
        <aside class="w-full md:w-[420px] flex-shrink-0 bg-slate-900/80 backdrop-blur-3xl border-l border-slate-800/80 flex flex-col z-30 absolute md:relative inset-y-0 right-0 transform transition-transform duration-300" :class="cartOpen ? 'translate-x-0' : 'translate-x-full md:translate-x-0'">
            <div class="h-20 px-6 flex items-center justify-between border-b border-slate-800/60 bg-slate-900/50">
                <div>
                    <h2 class="text-xl font-heading font-bold text-white">{{ selectedMode === 'dine_in' ? 'Dine-In Order' : 'Current Order' }}</h2>
                    <p class="text-xs text-indigo-400 font-medium mt-0.5">{{ cart.length }} Item{{ cart.length !== 1 ? 's' : '' }}</p>
                </div>
                <button class="md:hidden p-2 rounded-xl bg-slate-800 text-white" @click="cartOpen = false">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-6">
                <!-- Barcode & Tables -->
                <div class="space-y-3 animate-fade-in">
                    <div class="relative">
                        <input :value="barcodeInput" @input="onBarcodeInput" @keyup.enter="handleBarcodeScan" placeholder="Scan barcode..." class="glass-input w-full pl-10 py-3 rounded-xl text-sm">
                        <svg class="w-4 h-4 absolute left-4 top-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </div>

                    <div v-if="selectedMode === 'dine_in'" class="space-y-3 p-4 rounded-2xl glass-panel-dark border border-indigo-500/20">
                        <select v-model="selectedTableId" class="glass-input w-full py-3 px-4 rounded-xl text-sm appearance-none cursor-pointer">
                            <option value="" disabled selected class="bg-slate-900 text-slate-400">Select Dining Table</option>
                            <option v-for="table in tables" :key="table.id" :value="String(table.id)" class="bg-slate-900 text-white">
                                {{ table.name }} {{ activeTableMap[table.id] ? '(Occupied)' : '' }}
                            </option>
                        </select>
                        <input v-model="customerName" placeholder="Customer Name" class="glass-input w-full py-3 px-4 rounded-xl text-sm">
                    </div>
                </div>

                <!-- Editing Alert -->
                <div v-if="isEditingOrder" class="p-4 rounded-2xl bg-orange-500/10 border border-orange-500/20 text-orange-400 text-sm flex items-start gap-3 animate-slide-up">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <div>
                        <p class="font-bold">Editing Order {{ editingOrder.order_number }}</p>
                        <button @click="resetCheckout" class="mt-2 text-xs font-semibold px-3 py-1 rounded-lg bg-orange-500/20 hover:bg-orange-500/30 transition-colors">Cancel Edit</button>
                    </div>
                </div>

                <!-- Cart Items -->
                <div class="space-y-3">
                    <div v-if="!cart.length" class="py-12 flex flex-col items-center justify-center text-slate-500 border-2 border-dashed border-slate-800 rounded-3xl animate-fade-in">
                        <svg class="w-12 h-12 mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <p class="font-medium">Your cart is empty</p>
                    </div>

                    <div v-for="item in cart" :key="item.key" class="p-4 rounded-2xl glass-panel-dark animate-slide-up flex gap-4 border border-slate-800/80 hover:border-slate-700 transition-colors">
                        <img v-if="item.image_path" :src="item.image_path" class="w-16 h-16 rounded-xl object-cover border border-slate-800">
                        <div v-else class="w-16 h-16 rounded-xl bg-slate-800 flex items-center justify-center font-bold text-slate-500">{{ item.type.charAt(0).toUpperCase() }}</div>
                        
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-start">
                                <h4 class="font-semibold text-white truncate pr-2">{{ item.name }}</h4>
                                <button @click="updateQuantity(item.key, 0)" class="text-slate-500 hover:text-rose-400 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>
                            <p class="text-sm font-bold text-indigo-400 mt-1">{{ currency(item.price) }}</p>
                            
                            <div class="mt-3 flex items-center justify-between">
                                <div class="flex items-center gap-1 bg-slate-900 rounded-lg p-1 border border-slate-800">
                                    <button @click="updateQuantity(item.key, item.quantity - 1)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-400 hover:bg-slate-800 hover:text-white transition-colors">-</button>
                                    <span class="w-8 text-center text-sm font-bold text-white">{{ item.quantity }}</span>
                                    <button @click="updateQuantity(item.key, item.quantity + 1)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-400 hover:bg-slate-800 hover:text-white transition-colors">+</button>
                                </div>
                                <span class="font-bold text-white">{{ currency(item.price * item.quantity) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Tables Quick View -->
                <div v-if="activeOrders.length > 0 && selectedMode === 'dine_in'" class="mt-8 pt-6 border-t border-slate-800/60 animate-fade-in">
                    <h3 class="text-sm font-bold text-white uppercase tracking-widest mb-4">Active Tables</h3>
                    <div class="space-y-2">
                        <div v-for="order in activeOrders" :key="order.id" class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex justify-between items-center group hover:border-indigo-500/30 transition-colors">
                            <div>
                                <p class="font-bold text-white text-sm">{{ order.table?.name || 'Table' }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ currency(order.total_amount) }}</p>
                            </div>
                            <button @click="openSettlement(order)" class="px-3 py-1.5 rounded-lg bg-emerald-500/10 text-emerald-400 text-xs font-bold hover:bg-emerald-500/20 transition-colors border border-emerald-500/20">Settle</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checkout Area -->
            <div class="p-6 bg-slate-900 border-t border-slate-800/80 z-20">
                <div class="flex justify-between items-center mb-4">
                    <span class="text-sm text-slate-400 font-medium">Print Receipt</span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" v-model="printReceipt" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-500"></div>
                    </label>
                </div>
                
                <div class="space-y-2 mb-6">
                    <div class="flex justify-between text-sm text-slate-400"><span>Subtotal</span><span class="font-medium text-white">{{ currency(cartSubtotal) }}</span></div>
                    <div class="flex justify-between text-sm text-slate-400"><span>Tax ({{ taxRate }}%)</span><span class="font-medium text-white">{{ currency(taxAmount) }}</span></div>
                    <div class="flex justify-between text-xl font-bold text-white pt-3 border-t border-slate-800 mt-3"><span>Total</span><span class="text-indigo-400">{{ currency(grandTotal) }}</span></div>
                </div>
                
                <button @click="showCheckoutModal = true" :disabled="!cart.length" class="w-full btn-glow bg-gradient-to-r from-indigo-500 to-violet-600 text-white py-4 rounded-2xl font-bold text-lg disabled:opacity-50 disabled:cursor-not-allowed shadow-[0_10px_20px_rgba(99,102,241,0.2)]">
                    {{ isEditingOrder ? 'Update Order' : selectedMode === 'dine_in' ? 'Place Order' : 'Pay Now' }}
                </button>
            </div>
        </aside>

        <!-- Checkout Modal -->
        <div v-if="showCheckoutModal" class="no-print fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="resetCheckout"></div>
            <div class="relative w-full max-w-md glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-heading font-bold text-white">Checkout</h2>
                    <button @click="resetCheckout" class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-slate-400 mb-2">Priority</label>
                        <select v-model="selectedPriority" class="glass-input w-full p-3.5 rounded-xl appearance-none cursor-pointer font-medium text-white">
                            <option value="normal" class="bg-slate-900">Normal</option>
                            <option value="high" class="bg-slate-900">High Priority</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-400 mb-2">Payment Method</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button @click="paymentMethod = 'cash'" class="py-3 px-4 rounded-xl font-bold border transition-all" :class="paymentMethod === 'cash' ? 'bg-indigo-500/20 border-indigo-500 text-indigo-400' : 'bg-slate-800/50 border-slate-700 text-slate-400 hover:border-slate-600'">Cash</button>
                            <button @click="paymentMethod = 'card'" class="py-3 px-4 rounded-xl font-bold border transition-all" :class="paymentMethod === 'card' ? 'bg-indigo-500/20 border-indigo-500 text-indigo-400' : 'bg-slate-800/50 border-slate-700 text-slate-400 hover:border-slate-600'">Card</button>
                        </div>
                    </div>

                    <div v-if="paymentMethod === 'cash'">
                        <label class="block text-sm font-bold text-slate-400 mb-2">Cash Received</label>
                        <input v-model="cashReceived" type="number" class="glass-input w-full p-4 rounded-xl text-xl font-bold text-white text-center" placeholder="0.00">
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800 shadow-inner">
                        <div class="flex justify-between items-center text-sm text-slate-400 mb-2"><span>Total Due</span><span class="font-bold text-white">{{ currency(grandTotal) }}</span></div>
                        <div class="flex justify-between items-center text-lg font-bold text-emerald-400 pt-2 border-t border-slate-800 mt-2"><span>Change</span><span>{{ currency(changeDue) }}</span></div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button v-if="selectedMode === 'dine_in'" @click="submitOrder('pending')" class="flex-1 py-4 rounded-xl font-bold bg-slate-800 text-white border border-slate-700 hover:bg-slate-700 transition-colors">Save Unpaid</button>
                        <button @click="submitOrder('completed')" :disabled="isSubmitting || (paymentMethod === 'cash' && Number(cashReceived || 0) < grandTotal)" class="flex-1 btn-glow bg-gradient-to-r from-emerald-500 to-teal-500 text-white py-4 rounded-xl font-bold disabled:opacity-50 disabled:cursor-not-allowed shadow-[0_10px_20px_rgba(16,185,129,0.2)]">
                            {{ isSubmitting ? 'Processing...' : 'Confirm Payment' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settlement Modal -->
        <div v-if="settlementModal.open" class="no-print fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="settlementModal.open = false"></div>
            <div class="relative w-full max-w-sm glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto mb-4 border border-emerald-500/30">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h2 class="text-2xl font-heading font-bold text-white">{{ settlementModal.order?.table?.name }}</h2>
                    <p class="text-slate-400 mt-1">Settle Table Bill</p>
                </div>
                
                <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800 text-center mb-6">
                    <p class="text-sm text-slate-400 mb-1">Amount Due</p>
                    <p class="text-3xl font-bold text-emerald-400">{{ currency(settlementModal.order?.total_amount) }}</p>
                </div>
                
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <button @click="settlementModal.payment_method = 'cash'" class="py-3 rounded-xl font-bold border transition-all" :class="settlementModal.payment_method === 'cash' ? 'bg-emerald-500/20 border-emerald-500 text-emerald-400' : 'bg-slate-800 border-slate-700 text-slate-400'">Cash</button>
                    <button @click="settlementModal.payment_method = 'card'" class="py-3 rounded-xl font-bold border transition-all" :class="settlementModal.payment_method === 'card' ? 'bg-emerald-500/20 border-emerald-500 text-emerald-400' : 'bg-slate-800 border-slate-700 text-slate-400'">Card</button>
                </div>

                <div class="flex gap-3">
                    <button @click="settlementModal.open = false" class="flex-1 py-3 rounded-xl font-bold bg-slate-800 text-white hover:bg-slate-700 transition-colors">Cancel</button>
                    <button @click="settleOrder" class="flex-1 btn-glow bg-emerald-500 text-white py-3 rounded-xl font-bold shadow-[0_10px_20px_rgba(16,185,129,0.2)]">Confirm</button>
                </div>
            </div>
        </div>

        <!-- Success Toast -->
        <div v-if="successMessage" class="no-print fixed bottom-8 left-1/2 -translate-x-1/2 z-[70] px-6 py-4 rounded-2xl bg-emerald-500/10 backdrop-blur-xl border border-emerald-500/20 text-emerald-400 font-bold shadow-2xl flex items-center gap-3 animate-slide-up">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ successMessage }}
        </div>

        <div v-if="errorMessage" class="no-print fixed bottom-8 left-1/2 -translate-x-1/2 z-[71] max-w-md px-6 py-4 rounded-2xl bg-rose-500/12 backdrop-blur-xl border border-rose-500/25 text-rose-300 font-semibold shadow-2xl flex items-start gap-3 animate-slide-up">
            <svg class="w-6 h-6 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-7.938 4h15.876c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L2.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span>{{ errorMessage }}</span>
        </div>

        <!-- Mobile Cart Toggle FAB -->
        <button v-if="!cartOpen" @click="cartOpen = true" class="md:hidden fixed bottom-6 right-6 w-14 h-14 bg-indigo-500 text-white rounded-full flex items-center justify-center shadow-lg z-40 btn-glow">
            <div class="relative">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                <span v-if="cart.length" class="absolute -top-2 -right-2 w-5 h-5 bg-rose-500 rounded-full text-[10px] font-bold flex items-center justify-center border-2 border-indigo-500">{{ cart.length }}</span>
            </div>
        </button>
    </div>
</template>
