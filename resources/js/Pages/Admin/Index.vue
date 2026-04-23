<script setup>
import { computed, reactive, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    categories: Array,
    products: Array,
    deals: Array,
    tables: Array,
    users: Array,
    settings: Object,
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const adminCount = computed(() => props.users.filter((user) => user.role === 'admin').length);
const canDeleteUser = (user) => {
    if (!currentUser.value) return true;
    return !(user.id === currentUser.value.id && user.role === 'admin' && adminCount.value <= 1);
};

const productForm = reactive({ category_id: props.categories?.[0]?.id ?? '', name: '', description: '', price: '', image_path: '', stock_quantity: 0 });
const editingProduct = ref(null);
const editProductForm = reactive({ category_id: '', name: '', description: '', price: '', image_path: '', stock_quantity: 0 });

const activeTab = ref('settings');

const dealForm = reactive({ name: '', description: '', price: '', is_active: true, items: [{ product_id: props.products?.[0]?.id ?? '', quantity: 1 }] });
const editingDeal = ref(null);
const editDealForm = reactive({ name: '', description: '', price: '', is_active: true, items: [] });

const userForm = reactive({ name: '', email: '', role: 'staff', password: '' });
const editingUser = ref(null);
const editUserForm = reactive({ name: '', email: '', role: 'staff', password: '' });

const tableForm = reactive({ name: '', seats: 4, is_active: true });
const editingTable = ref(null);
const editTableForm = reactive({ name: '', seats: 4, is_active: true });

const settingsForm = reactive({ site_name: props.settings?.site_name ?? '', address: props.settings?.address ?? '', phone_primary: props.settings?.phone_primary ?? '', phone_secondary: props.settings?.phone_secondary ?? '', receipt_footer_message: props.settings?.receipt_footer_message ?? '', logo_path: props.settings?.logo_path ?? '', tax_rate: props.settings?.tax_rate ?? 5 });

const currency = (value) => new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(value ?? 0);

const logout = () => router.post('/logout');
const addDealLine = () => dealForm.items.push({ product_id: props.products?.[0]?.id ?? '', quantity: 1 });
const addEditDealLine = () => editDealForm.items.push({ product_id: props.products?.[0]?.id ?? '', quantity: 1 });
const newCategoryName = ref('');
const showNewCategoryModal = ref(false);

const createCategory = () => {
    if (!newCategoryName.value.trim()) return;

    router.post('/admin/categories', { name: newCategoryName.value.trim() }, {
        preserveState: true,
        onSuccess: () => {
            productForm.category_id = '';
            newCategoryName.value = '';
            showNewCategoryModal.value = false;
            successMessage.value = 'Category created!';
            showSaveSuccess.value = true;
        }
    });
};

const deleteCategory = (category) => {
    if (!confirm(`Delete "${category.name}" category? Products will be unassigned.`)) return;

    router.delete(`/admin/categories/${category.id}`, {
        preserveState: true,
        onSuccess: () => {
            successMessage.value = 'Category deleted!';
            showSaveSuccess.value = true;
        }
    });
};

const createProduct = () => { router.post('/admin/products', productForm, { onSuccess: () => { successMessage.value = 'Product saved!'; showSaveSuccess.value = true; } }); };
const createDeal = () => { router.post('/admin/deals', dealForm, { onSuccess: () => { successMessage.value = 'Deal saved!'; showSaveSuccess.value = true; Object.assign(dealForm, { name: '', description: '', price: '', is_active: true, items: [{ product_id: props.products?.[0]?.id ?? '', quantity: 1 }] }); } }); };
const createUser = () => { router.post('/admin/users', userForm, { onSuccess: () => { successMessage.value = 'User created!'; showSaveSuccess.value = true; Object.assign(userForm, { name: '', email: '', role: 'staff', password: '' }); } }); };
const createTable = () => { router.post('/admin/tables', tableForm, { onSuccess: () => { successMessage.value = 'Table created!'; showSaveSuccess.value = true; } }); };
const saveSettings = () => { router.put('/admin/settings', settingsForm, { onSuccess: () => { successMessage.value = 'Settings saved!'; showSaveSuccess.value = true; } }); };

const openEditProduct = (product) => {
    editingProduct.value = product;
    Object.assign(editProductForm, { category_id: product.category_id, name: product.name, description: product.description, price: product.price, image_path: product.image_path, stock_quantity: product.stock_quantity });
};
const updateProduct = () => { router.put(`/admin/products/${editingProduct.value.id}`, editProductForm, { onSuccess: () => { successMessage.value = 'Product updated!'; showSaveSuccess.value = true; editingProduct.value = null; } }); };

const openEditDeal = (deal) => {
    editingDeal.value = deal;
    Object.assign(editDealForm, { name: deal.name, description: deal.description, price: deal.price, is_active: deal.is_active, items: deal.items.map(item => ({ product_id: item.product_id, quantity: item.quantity })) });
};
const updateDeal = () => { router.put(`/admin/deals/${editingDeal.value.id}`, editDealForm, { onSuccess: () => { successMessage.value = 'Deal updated!'; showSaveSuccess.value = true; editingDeal.value = null; } }); };

const openEditUser = (user) => { editingUser.value = user; Object.assign(editUserForm, { name: user.name, email: user.email, role: user.role, password: '' }); };
const updateUser = () => { router.put(`/admin/users/${editingUser.value.id}`, editUserForm, { onSuccess: () => { successMessage.value = 'User updated!'; showSaveSuccess.value = true; editingUser.value = null; } }); };

const openEditTable = (table) => { editingTable.value = table; Object.assign(editTableForm, { name: table.name, seats: table.seats, is_active: table.is_active }); };
const updateTable = () => { router.put(`/admin/tables/${editingTable.value.id}`, editTableForm, { onSuccess: () => { successMessage.value = 'Table updated!'; showSaveSuccess.value = true; editingTable.value = null; } }); };

// Selection state
const selectedProducts = ref([]);
const selectedDeals = ref([]);
const selectedTables = ref([]);
const selectedUsers = ref([]);

const showDeleteModal = ref(false);
const deleteType = ref('');
const itemToDelete = ref(null);
const showSuccessModal = ref(false);
const successMessage = ref('');
const successType = ref('');

const toggleSelect = (listName, id) => {
    let list;
    if (listName === 'products') list = selectedProducts;
    else if (listName === 'deals') list = selectedDeals;
    else if (listName === 'tables') list = selectedTables;
    else if (listName === 'users') list = selectedUsers;
    const index = list.value.indexOf(id);
    if (index === -1) list.value.push(id);
    else list.value.splice(index, 1);
};

const confirmDelete = (type, item) => { deleteType.value = type; itemToDelete.value = item; showDeleteModal.value = true; };
const confirmBatchDelete = (type) => { deleteType.value = type; showDeleteModal.value = true; };

const executeDelete = () => {
    if (itemToDelete.value) {
        if (deleteType.value === 'product') router.delete(`/admin/products/${itemToDelete.value.id}`, { onFinish: () => {} });
        else if (deleteType.value === 'deal') router.delete(`/admin/deals/${itemToDelete.value.id}`, { onFinish: () => {} });
        else if (deleteType.value === 'table') router.delete(`/admin/tables/${itemToDelete.value.id}`, { onFinish: () => {} });
        else if (deleteType.value === 'user') router.delete(`/admin/users/${itemToDelete.value.id}`, { onFinish: () => {} });
    } else {
        if (deleteType.value === 'product' && selectedProducts.value.length > 0) router.post('/admin/products/batch', { ids: selectedProducts.value }, { onSuccess: () => {} });
        else if (deleteType.value === 'deal' && selectedDeals.value.length > 0) router.post('/admin/deals/batch', { ids: selectedDeals.value }, { onSuccess: () => {} });
        else if (deleteType.value === 'table' && selectedTables.value.length > 0) router.post('/admin/tables/batch', { ids: selectedTables.value }, { onSuccess: () => {} });
        else if (deleteType.value === 'user' && selectedUsers.value.length > 0) router.post('/admin/users/batch', { ids: selectedUsers.value }, { onSuccess: () => {} });
    }
    showDeleteModal.value = false;
    if (deleteType.value === 'product') successMessage.value = itemToDelete.value ? 'Product deleted!' : `${selectedProducts.value.length} products deleted!`;
    else if (deleteType.value === 'deal') successMessage.value = itemToDelete.value ? 'Deal deleted!' : `${selectedDeals.value.length} deals deleted!`;
    else if (deleteType.value === 'table') successMessage.value = itemToDelete.value ? 'Table deleted!' : `${selectedTables.value.length} tables deleted!`;
    else if (deleteType.value === 'user') successMessage.value = itemToDelete.value ? 'User deleted!' : `${selectedUsers.value.length} users deleted!`;
    showSuccessModal.value = true;
    selectedProducts.value = []; selectedDeals.value = []; selectedTables.value = []; selectedUsers.value = [];
    itemToDelete.value = null;
};

const cancelDelete = () => { showDeleteModal.value = false; itemToDelete.value = null; deleteType.value = ''; };
const showSaveSuccess = ref(false);
const closeSuccessModal = () => { showSuccessModal.value = false; successMessage.value = ''; showSaveSuccess.value = false; };

const getDeleteMessage = () => {
    if (itemToDelete.value) return `Delete "${itemToDelete.value.name}"?`;
    if (deleteType.value === 'product') return `Delete ${selectedProducts.value.length} selected product(s)?`;
    if (deleteType.value === 'deal') return `Delete ${selectedDeals.value.length} selected deal(s)?`;
    if (deleteType.value === 'table') return `Delete ${selectedTables.value.length} selected table(s)?`;
    if (deleteType.value === 'user') return `Delete ${selectedUsers.value.length} selected user(s)?`;
    return 'Confirm delete?';
};
</script>

<template>
    <div class="min-h-screen bg-slate-950 text-slate-300 font-sans selection:bg-indigo-500/30 overflow-hidden flex flex-col md:flex-row">
        
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 flex-shrink-0 bg-slate-900/40 backdrop-blur-2xl border-r border-slate-800/60 flex flex-col z-20">
            <div class="h-20 flex items-center px-6 border-b border-slate-800/60">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-bold text-xl shadow-[0_0_15px_rgba(99,102,241,0.5)]">
                    A
                </div>
                <div class="ml-3">
                    <h1 class="text-white font-heading font-bold text-lg leading-tight tracking-wide">Fast<span class="text-indigo-400">Admin</span></h1>
                </div>
            </div>
            
            <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-2 custom-scrollbar">
                <button @click="activeTab = 'settings'" class="w-full flex items-center px-4 py-3 rounded-2xl transition-all duration-300" :class="activeTab === 'settings' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 shadow-inner' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="font-bold text-sm">Settings</span>
                </button>
                <button @click="activeTab = 'products'" class="w-full flex items-center px-4 py-3 rounded-2xl transition-all duration-300" :class="activeTab === 'products' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 shadow-inner' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    <span class="font-bold text-sm">Products</span>
                </button>
                <button @click="activeTab = 'deals'" class="w-full flex items-center px-4 py-3 rounded-2xl transition-all duration-300" :class="activeTab === 'deals' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 shadow-inner' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path></svg>
                    <span class="font-bold text-sm">Deals</span>
                </button>
                <button @click="activeTab = 'users'" class="w-full flex items-center px-4 py-3 rounded-2xl transition-all duration-300" :class="activeTab === 'users' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 shadow-inner' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="font-bold text-sm">Users</span>
                </button>
                <button @click="activeTab = 'tables'" class="w-full flex items-center px-4 py-3 rounded-2xl transition-all duration-300" :class="activeTab === 'tables' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 shadow-inner' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white'">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    <span class="font-bold text-sm">Tables</span>
                </button>
            </nav>

            <div class="p-4 border-t border-slate-800/60 space-y-3">
                <a href="/pos" class="flex items-center justify-center w-full py-3 rounded-xl bg-slate-800/50 hover:bg-slate-700/50 text-white font-medium transition-colors border border-slate-700/50">
                    Terminal POS
                </a>
                <button @click="logout" class="flex items-center justify-center w-full py-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-medium transition-colors border border-rose-500/20">
                    Logout
                </button>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col relative z-10 overflow-hidden bg-slate-900/30">
            <header class="h-20 px-6 md:px-10 flex items-center justify-between border-b border-slate-800/60 bg-slate-900/20 backdrop-blur-md">
                <div>
                    <h2 class="text-2xl font-heading font-semibold text-white capitalize tracking-tight">{{ activeTab }}</h2>
                    <p class="text-xs uppercase tracking-widest text-slate-500 mt-0.5">Management Console</p>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-6 md:p-10 custom-scrollbar">
                
                <div v-if="page.props.flash?.success" class="mb-6 p-4 rounded-2xl glass-panel-dark border border-emerald-500/30 text-emerald-400 flex items-center gap-3 animate-slide-up">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="font-bold">{{ page.props.flash.success.message }}</p>
                </div>

                <!-- Settings Tab -->
                <div v-show="activeTab === 'settings'" class="animate-fade-in max-w-4xl space-y-6">
                    <section class="glass-panel-dark rounded-[2rem] p-8 border border-slate-800/60">
                        <div class="mb-8">
                            <h3 class="text-xl font-heading font-bold text-white">General Settings</h3>
                            <p class="text-sm text-slate-400 mt-1">Configure your restaurant's core information.</p>
                        </div>
                        <div class="grid gap-6 md:grid-cols-2">
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Restaurant Name</span><input v-model="settingsForm.site_name" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Primary Phone</span><input v-model="settingsForm.phone_primary" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Secondary Phone</span><input v-model="settingsForm.phone_secondary" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Tax Rate (%)</span><input v-model="settingsForm.tax_rate" type="number" step="0.01" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2 md:col-span-2"><span class="text-sm font-bold text-slate-400">Address</span><input v-model="settingsForm.address" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2 md:col-span-2"><span class="text-sm font-bold text-slate-400">Logo URL</span><input v-model="settingsForm.logo_path" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2 md:col-span-2"><span class="text-sm font-bold text-slate-400">Receipt Footer Message</span><input v-model="settingsForm.receipt_footer_message" class="glass-input p-4 rounded-xl text-white"></label>
                        </div>
                        <div class="mt-8 pt-6 border-t border-slate-800/60">
                            <button type="button" class="btn-glow bg-indigo-600 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30" @click="saveSettings">Save Settings</button>
                        </div>
                    </section>
                </div>

                <!-- Products Tab -->
                <div v-show="activeTab === 'products'" class="animate-fade-in max-w-5xl space-y-8">
                    <section class="glass-panel-dark rounded-[2rem] p-8 border border-slate-800/60">
                        <div class="mb-8">
                            <h3 class="text-xl font-heading font-bold text-white">Add New Product</h3>
                            <p class="text-sm text-slate-400 mt-1">Add items to your point of sale menu.</p>
                        </div>
                        <div class="grid gap-6 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-bold text-slate-400 mb-2">Category</label>
                                <select v-model="productForm.category_id" class="glass-input w-full p-4 rounded-xl text-white appearance-none cursor-pointer">
                                    <optgroup label="Categories" class="bg-slate-900 text-white">
                                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </optgroup>
                                </select>
                                <button type="button" class="mt-3 w-full py-3 rounded-xl border border-dashed border-indigo-500/50 text-indigo-400 font-bold hover:bg-indigo-500/10 transition-colors" @click="showNewCategoryModal = true">+ New Category</button>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-400 mb-2">Product Name</label>
                                <input v-model="productForm.name" class="glass-input w-full p-4 rounded-xl text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-400 mb-2">Price</label>
                                <input v-model="productForm.price" type="number" step="0.01" class="glass-input w-full p-4 rounded-xl text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-400 mb-2">Stock Quantity</label>
                                <input v-model="productForm.stock_quantity" type="number" class="glass-input w-full p-4 rounded-xl text-white">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-slate-400 mb-2">Image URL</label>
                                <input v-model="productForm.image_path" class="glass-input w-full p-4 rounded-xl text-white">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-slate-400 mb-2">Description</label>
                                <textarea v-model="productForm.description" class="glass-input w-full p-4 rounded-xl text-white min-h-[100px]"></textarea>
                            </div>
                        </div>
                        <div class="mt-8 pt-6 border-t border-slate-800/60">
                            <button type="button" class="btn-glow bg-indigo-600 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30" @click="createProduct">Save Product</button>
                        </div>
                    </section>

                    <section>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-xl font-heading font-bold text-white">Menu Items</h3>
                            <div v-if="selectedProducts.length > 0" class="flex items-center gap-3 bg-rose-500/10 border border-rose-500/20 px-4 py-2 rounded-xl">
                                <span class="text-sm font-bold text-rose-400">{{ selectedProducts.length }} selected</span>
                                <button class="bg-rose-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-lg shadow-rose-500/20" @click="confirmBatchDelete('product')">Delete All</button>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <article v-for="product in products" :key="product.id" class="glass-panel-dark rounded-2xl p-4 border border-slate-800/60 transition-colors" :class="{'border-indigo-500/50 bg-indigo-500/5': selectedProducts.includes(product.id)}">
                                <div class="flex items-start gap-4">
                                    <input type="checkbox" :checked="selectedProducts.includes(product.id)" class="mt-1 h-5 w-5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500 focus:ring-offset-slate-900" @change="toggleSelect('products', product.id)">
                                    <img :src="product.image_path || 'https://placehold.co/100x100/1e293b/6366f1?text=img'" class="w-16 h-16 rounded-xl object-cover border border-slate-800">
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-bold text-white truncate">{{ product.name }}</h4>
                                        <p class="text-xs text-slate-400 mt-1">{{ product.category?.name }}</p>
                                        <p class="text-sm font-bold text-indigo-400 mt-2">{{ currency(product.price) }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Stock {{ product.stock_quantity }}</span>
                                    <div class="flex gap-2">
                                        <button @click="openEditProduct(product)" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold hover:bg-slate-700 transition-colors">Edit</button>
                                        <button @click="confirmDelete('product', product)" class="px-3 py-1.5 rounded-lg bg-rose-500/10 text-rose-400 text-xs font-bold border border-rose-500/20 hover:bg-rose-500/20 transition-colors">Delete</button>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>

                <!-- Deals Tab -->
                <div v-show="activeTab === 'deals'" class="animate-fade-in max-w-5xl space-y-8">
                    <section class="glass-panel-dark rounded-[2rem] p-8 border border-slate-800/60">
                        <div class="mb-8">
                            <h3 class="text-xl font-heading font-bold text-white">Create Special Deal</h3>
                            <p class="text-sm text-slate-400 mt-1">Bundle products together at a discounted price.</p>
                        </div>
                        <div class="grid gap-6">
                            <div class="grid md:grid-cols-2 gap-6">
                                <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Deal Name</span><input v-model="dealForm.name" class="glass-input p-4 rounded-xl text-white"></label>
                                <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Deal Price</span><input v-model="dealForm.price" type="number" step="0.01" class="glass-input p-4 rounded-xl text-white"></label>
                            </div>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Description</span><textarea v-model="dealForm.description" class="glass-input p-4 rounded-xl text-white min-h-[80px]"></textarea></label>
                            
                            <label class="flex items-center gap-3 p-4 rounded-xl bg-slate-900 border border-slate-800 cursor-pointer w-max">
                                <input v-model="dealForm.is_active" type="checkbox" class="w-5 h-5 rounded border-slate-700 bg-slate-800 text-indigo-500 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-white">Deal is currently active</span>
                            </label>

                            <div class="mt-4">
                                <label class="block text-sm font-bold text-slate-400 mb-3">Included Items</label>
                                <div class="space-y-3 p-5 rounded-2xl bg-slate-900/50 border border-slate-800/80">
                                    <div v-for="(item, index) in dealForm.items" :key="index" class="flex items-center gap-3">
                                        <select v-model="item.product_id" class="glass-input flex-1 p-3.5 rounded-xl text-white appearance-none cursor-pointer">
                                            <option v-for="p in products" :key="p.id" :value="p.id" class="bg-slate-900">{{ p.name }}</option>
                                        </select>
                                        <div class="w-24">
                                            <input v-model="item.quantity" type="number" min="1" class="glass-input w-full p-3.5 rounded-xl text-white text-center">
                                        </div>
                                        <button @click="dealForm.items.splice(index, 1)" class="w-12 h-12 flex items-center justify-center rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500/20 transition-colors">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                    <button @click="addDealLine" class="mt-4 w-full py-3 rounded-xl border border-dashed border-indigo-500/50 text-indigo-400 font-bold hover:bg-indigo-500/10 transition-colors">+ Add Another Product</button>
                                </div>
                            </div>
                        </div>
                        <div class="mt-8 pt-6 border-t border-slate-800/60">
                            <button type="button" class="btn-glow bg-indigo-600 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30" @click="createDeal">Save Deal</button>
                        </div>
                    </section>

                    <section>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-xl font-heading font-bold text-white">Active Deals</h3>
                            <div v-if="selectedDeals.length > 0" class="flex items-center gap-3 bg-rose-500/10 border border-rose-500/20 px-4 py-2 rounded-xl">
                                <span class="text-sm font-bold text-rose-400">{{ selectedDeals.length }} selected</span>
                                <button class="bg-rose-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-lg shadow-rose-500/20" @click="confirmBatchDelete('deal')">Delete All</button>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <article v-for="deal in deals" :key="deal.id" class="glass-panel-dark rounded-2xl p-5 border border-slate-800/60 transition-colors" :class="{'border-indigo-500/50 bg-indigo-500/5': selectedDeals.includes(deal.id)}">
                                <div class="flex items-start gap-4">
                                    <input type="checkbox" :checked="selectedDeals.includes(deal.id)" class="mt-1 h-5 w-5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500" @change="toggleSelect('deals', deal.id)">
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <h4 class="font-bold text-white text-lg">{{ deal.name }}</h4>
                                            <span class="px-3 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold text-sm">{{ currency(deal.price) }}</span>
                                        </div>
                                        <p class="text-sm text-slate-400 mt-2">{{ deal.description }}</p>
                                        <div class="mt-4 p-3 rounded-xl bg-slate-900 border border-slate-800">
                                            <p class="text-xs font-bold text-indigo-400 uppercase tracking-widest mb-2">Includes</p>
                                            <ul class="text-sm text-white font-medium space-y-1">
                                                <li v-for="i in deal.items" :key="i.id">• {{ i.quantity }}x {{ i.product?.name }}</li>
                                            </ul>
                                        </div>
                                        <div class="mt-5 flex gap-2 justify-end">
                                            <button @click="openEditDeal(deal)" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-bold hover:bg-slate-700 transition-colors">Edit</button>
                                            <button @click="confirmDelete('deal', deal)" class="px-4 py-2 rounded-xl bg-rose-500/10 text-rose-400 text-sm font-bold border border-rose-500/20 hover:bg-rose-500/20 transition-colors">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>

                <!-- Users Tab -->
                <div v-show="activeTab === 'users'" class="animate-fade-in max-w-5xl space-y-8">
                    <section class="glass-panel-dark rounded-[2rem] p-8 border border-slate-800/60">
                        <div class="mb-8">
                            <h3 class="text-xl font-heading font-bold text-white">Create User</h3>
                            <p class="text-sm text-slate-400 mt-1">Add staff or administrators to the system.</p>
                        </div>
                        <div class="grid gap-6 md:grid-cols-2">
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Full Name</span><input v-model="userForm.name" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Email</span><input v-model="userForm.email" type="email" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2">
                                <span class="text-sm font-bold text-slate-400">Role</span>
                                <select v-model="userForm.role" class="glass-input p-4 rounded-xl text-white appearance-none cursor-pointer">
                                    <option value="staff" class="bg-slate-900">Staff (POS Only)</option>
                                    <option value="admin" class="bg-slate-900">Administrator</option>
                                </select>
                            </label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Password</span><input v-model="userForm.password" type="password" class="glass-input p-4 rounded-xl text-white"></label>
                        </div>
                        <div v-if="page.props.errors && Object.keys(page.props.errors).length" class="mt-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-sm font-bold text-rose-400">
                            <p v-for="(m,f) in page.props.errors" :key="f">• {{ m }}</p>
                        </div>
                        <div class="mt-8 pt-6 border-t border-slate-800/60">
                            <button type="button" class="btn-glow bg-indigo-600 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30" @click="createUser">Create User</button>
                        </div>
                    </section>

                    <section>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-xl font-heading font-bold text-white">System Users</h3>
                            <div v-if="selectedUsers.length > 0" class="flex items-center gap-3 bg-rose-500/10 border border-rose-500/20 px-4 py-2 rounded-xl">
                                <span class="text-sm font-bold text-rose-400">{{ selectedUsers.length }} selected</span>
                                <button class="bg-rose-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-lg shadow-rose-500/20" @click="confirmBatchDelete('user')">Delete All</button>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <article v-for="user in users" :key="user.id" class="glass-panel-dark rounded-2xl p-5 border border-slate-800/60 transition-colors" :class="{'border-indigo-500/50 bg-indigo-500/5': selectedUsers.includes(user.id)}">
                                <div class="flex items-start gap-4">
                                    <input type="checkbox" :checked="selectedUsers.includes(user.id)" class="mt-1 h-5 w-5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500" @change="toggleSelect('users', user.id)">
                                    <div class="w-12 h-12 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-500/30">{{ user.name.charAt(0) }}</div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-bold text-white truncate">{{ user.name }}</h4>
                                        <p class="text-xs text-slate-400 mt-1 truncate">{{ user.email }}</p>
                                        <span class="inline-block mt-2 px-2 py-1 rounded-md text-[10px] font-bold uppercase tracking-widest" :class="user.role === 'admin' ? 'bg-violet-500/20 text-violet-400 border border-violet-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700'">{{ user.role }}</span>
                                    </div>
                                </div>
                                <div class="mt-5 pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                                    <button @click="openEditUser(user)" class="px-4 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold hover:bg-slate-700 transition-colors">Edit</button>
                                    <button @click="confirmDelete('user', user)" class="px-4 py-1.5 rounded-lg text-xs font-bold transition-colors" :class="canDeleteUser(user) ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500/20' : 'bg-slate-800 text-slate-500 cursor-not-allowed'" :disabled="!canDeleteUser(user)">Delete</button>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>

                <!-- Tables Tab -->
                <div v-show="activeTab === 'tables'" class="animate-fade-in max-w-5xl space-y-8">
                    <section class="glass-panel-dark rounded-[2rem] p-8 border border-slate-800/60">
                        <div class="mb-8">
                            <h3 class="text-xl font-heading font-bold text-white">Add Dining Table</h3>
                            <p class="text-sm text-slate-400 mt-1">Manage physical tables for dine-in orders.</p>
                        </div>
                        <div class="grid gap-6 md:grid-cols-2">
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Table Name/Number</span><input v-model="tableForm.name" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Seat Capacity</span><input v-model="tableForm.seats" type="number" min="1" class="glass-input p-4 rounded-xl text-white"></label>
                            <label class="flex items-center gap-3 p-4 rounded-xl bg-slate-900 border border-slate-800 cursor-pointer w-max md:col-span-2">
                                <input v-model="tableForm.is_active" type="checkbox" class="w-5 h-5 rounded border-slate-700 bg-slate-800 text-indigo-500 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-white">Table is active</span>
                            </label>
                        </div>
                        <div class="mt-8 pt-6 border-t border-slate-800/60">
                            <button type="button" class="btn-glow bg-indigo-600 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30" @click="createTable">Create Table</button>
                        </div>
                    </section>

                    <section>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-xl font-heading font-bold text-white">Dining Layout</h3>
                            <div v-if="selectedTables.length > 0" class="flex items-center gap-3 bg-rose-500/10 border border-rose-500/20 px-4 py-2 rounded-xl">
                                <span class="text-sm font-bold text-rose-400">{{ selectedTables.length }} selected</span>
                                <button class="bg-rose-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-lg shadow-rose-500/20" @click="confirmBatchDelete('table')">Delete All</button>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-4">
                            <article v-for="table in tables" :key="table.id" class="glass-panel-dark rounded-2xl p-5 border border-slate-800/60 transition-colors" :class="{'border-indigo-500/50 bg-indigo-500/5': selectedTables.includes(table.id)}">
                                <div class="flex items-start justify-between mb-4">
                                    <input type="checkbox" :checked="selectedTables.includes(table.id)" class="mt-1 h-5 w-5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500" @change="toggleSelect('tables', table.id)">
                                    <div class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                    </div>
                                </div>
                                <h4 class="font-bold text-white text-lg">{{ table.name }}</h4>
                                <p class="text-sm font-medium text-slate-400 mt-1">{{ table.seats }} Seats • <span :class="table.is_active ? 'text-emerald-400' : 'text-rose-400'">{{ table.is_active ? 'Active' : 'Hidden' }}</span></p>
                                
                                <div class="mt-5 pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                                    <button @click="openEditTable(table)" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold hover:bg-slate-700 transition-colors">Edit</button>
                                    <button @click="confirmDelete('table', table)" class="px-3 py-1.5 rounded-lg bg-rose-500/10 text-rose-400 text-xs font-bold border border-rose-500/20 hover:bg-rose-500/20 transition-colors">Delete</button>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <!-- New Category Modal -->
        <div v-if="showNewCategoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="showNewCategoryModal = false"></div>
            <div class="relative w-full max-w-sm glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-heading font-bold text-white">Add Category</h2>
                    <button @click="showNewCategoryModal = false" class="text-slate-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                </div>
                <div>
                    <input v-model="newCategoryName" placeholder="Category name" class="glass-input w-full p-4 rounded-xl text-white mb-6">
                    <button @click="createCategory" class="btn-glow w-full bg-indigo-600 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30">Create</button>
                </div>
            </div>
        </div>

        <!-- Edit Product Modal -->
        <div v-if="editingProduct" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="editingProduct = null"></div>
            <div class="relative w-full max-w-lg glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700 max-h-[90vh] overflow-y-auto custom-scrollbar">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-heading font-bold text-white">Edit {{ editingProduct.name }}</h2>
                    <button @click="editingProduct = null" class="text-slate-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                </div>
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-bold text-slate-400 mb-2">Category</label>
                        <select v-model="editProductForm.category_id" class="glass-input w-full p-3.5 rounded-xl text-white appearance-none cursor-pointer">
                            <option v-for="c in categories" :key="c.id" :value="c.id" class="bg-slate-900">{{ c.name }}</option>
                        </select>
                        <div class="mt-2 text-xs text-rose-400 text-right"><span class="cursor-pointer font-bold hover:text-rose-300" @click="deleteCategory(categories.find(c => c.id === editProductForm.category_id))">Delete Category</span></div>
                    </div>
                    <div><label class="block text-sm font-bold text-slate-400 mb-2">Name</label><input v-model="editProductForm.name" class="glass-input w-full p-3.5 rounded-xl text-white"></div>
                    <div><label class="block text-sm font-bold text-slate-400 mb-2">Price</label><input v-model="editProductForm.price" type="number" step="0.01" class="glass-input w-full p-3.5 rounded-xl text-white"></div>
                    <div><label class="block text-sm font-bold text-slate-400 mb-2">Stock</label><input v-model="editProductForm.stock_quantity" type="number" class="glass-input w-full p-3.5 rounded-xl text-white"></div>
                    <div class="md:col-span-2"><label class="block text-sm font-bold text-slate-400 mb-2">Image URL</label><input v-model="editProductForm.image_path" class="glass-input w-full p-3.5 rounded-xl text-white"></div>
                    <div class="md:col-span-2"><label class="block text-sm font-bold text-slate-400 mb-2">Description</label><textarea v-model="editProductForm.description" class="glass-input w-full p-3.5 rounded-xl text-white min-h-[80px]"></textarea></div>
                </div>
                <button @click="updateProduct" class="btn-glow mt-8 w-full bg-indigo-600 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30">Update Product</button>
            </div>
        </div>

        <!-- Edit Deal Modal -->
        <div v-if="editingDeal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="editingDeal = null"></div>
            <div class="relative w-full max-w-lg glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700 max-h-[90vh] overflow-y-auto custom-scrollbar">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-heading font-bold text-white">Edit {{ editingDeal.name }}</h2>
                    <button @click="editingDeal = null" class="text-slate-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                </div>
                <div class="grid gap-5">
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Name</span><input v-model="editDealForm.name" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Price</span><input v-model="editDealForm.price" type="number" step="0.01" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Description</span><textarea v-model="editDealForm.description" class="glass-input p-3.5 rounded-xl text-white min-h-[80px]"></textarea></label>
                    <label class="flex items-center gap-3 mt-2"><input v-model="editDealForm.is_active" type="checkbox" class="w-5 h-5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500"><span class="text-sm font-bold text-white">Deal is active</span></label>
                    
                    <div class="mt-4 p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                        <p class="text-sm font-bold text-slate-400 mb-2">Included Items</p>
                        <div v-for="(item, index) in editDealForm.items" :key="index" class="flex gap-2">
                            <select v-model="item.product_id" class="glass-input flex-1 p-3 rounded-xl text-white appearance-none">
                                <option v-for="p in products" :key="p.id" :value="p.id" class="bg-slate-900">{{ p.name }}</option>
                            </select>
                            <input v-model="item.quantity" type="number" min="1" class="glass-input w-20 p-3 rounded-xl text-white text-center">
                            <button @click="editDealForm.items.splice(index, 1)" class="w-12 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500/20 transition-colors">×</button>
                        </div>
                        <button @click="addEditDealLine" class="w-full py-2 rounded-xl border border-dashed border-indigo-500/50 text-indigo-400 font-bold hover:bg-indigo-500/10 text-sm mt-2">+ Add Item</button>
                    </div>
                </div>
                <button @click="updateDeal" class="btn-glow mt-8 w-full bg-indigo-600 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30">Update Deal</button>
            </div>
        </div>

        <!-- Edit User/Table Modals... Using similar dark styling -->
        <div v-if="editingUser" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="editingUser = null"></div>
            <div class="relative w-full max-w-md glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-heading font-bold text-white">Edit {{ editingUser.name }}</h2>
                    <button @click="editingUser = null" class="text-slate-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                </div>
                <div class="grid gap-5">
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Name</span><input v-model="editUserForm.name" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Email</span><input v-model="editUserForm.email" type="email" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="grid gap-2">
                        <span class="text-sm font-bold text-slate-400">Role</span>
                        <select v-model="editUserForm.role" class="glass-input p-3.5 rounded-xl text-white appearance-none">
                            <option value="staff" class="bg-slate-900">Staff</option><option value="admin" class="bg-slate-900">Admin</option>
                        </select>
                    </label>
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">New Password (optional)</span><input v-model="editUserForm.password" type="password" class="glass-input p-3.5 rounded-xl text-white"></label>
                </div>
                <button @click="updateUser" class="btn-glow mt-8 w-full bg-indigo-600 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30">Update User</button>
            </div>
        </div>

        <div v-if="editingTable" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="editingTable = null"></div>
            <div class="relative w-full max-w-md glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-heading font-bold text-white">Edit {{ editingTable.name }}</h2>
                    <button @click="editingTable = null" class="text-slate-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                </div>
                <div class="grid gap-5">
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Name</span><input v-model="editTableForm.name" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="grid gap-2"><span class="text-sm font-bold text-slate-400">Seats</span><input v-model="editTableForm.seats" type="number" min="1" class="glass-input p-3.5 rounded-xl text-white"></label>
                    <label class="flex items-center gap-3 mt-2"><input v-model="editTableForm.is_active" type="checkbox" class="w-5 h-5 rounded border-slate-700 bg-slate-900 text-indigo-500"><span class="text-sm font-bold text-white">Table is active</span></label>
                </div>
                <button @click="updateTable" class="btn-glow mt-8 w-full bg-indigo-600 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-600/30">Update Table</button>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="cancelDelete"></div>
            <div class="relative w-full max-w-md glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700 text-center">
                <div class="w-16 h-16 rounded-full bg-rose-500/20 text-rose-400 flex items-center justify-center mx-auto mb-4 border border-rose-500/30">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h3 class="text-xl font-heading font-bold text-white">Confirm Delete</h3>
                <p class="mt-2 text-sm text-slate-400">{{ getDeleteMessage() }}</p>
                <div class="mt-8 flex gap-3">
                    <button @click="cancelDelete" class="flex-1 py-3.5 rounded-xl font-bold bg-slate-800 text-white hover:bg-slate-700 transition-colors">Cancel</button>
                    <button @click="executeDelete" class="flex-1 btn-glow bg-rose-500 text-white py-3.5 rounded-xl font-bold shadow-[0_10px_20px_rgba(244,63,94,0.2)]">Delete</button>
                </div>
            </div>
        </div>
        
        <!-- Success Modal -->
        <div v-if="showSuccessModal || showSaveSuccess" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md animate-fade-in" @click="closeSuccessModal"></div>
            <div class="relative w-full max-w-sm glass-panel-dark rounded-[2rem] p-8 shadow-2xl animate-scale-in border border-slate-700 text-center">
                <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto mb-4 border border-emerald-500/30">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-xl font-heading font-bold text-white">Success!</h3>
                <p class="mt-2 text-sm text-slate-400">{{ successMessage }}</p>
                <button @click="closeSuccessModal" class="mt-8 w-full btn-glow bg-emerald-500 text-white py-3.5 rounded-xl font-bold shadow-[0_10px_20px_rgba(16,185,129,0.2)]">Done</button>
            </div>
        </div>
    </div>
</template>

<style>
@keyframes bounce-in { 0% { transform: scale(0.5); opacity: 0; } 50% { transform: scale(1.1); } 100% { transform: scale(1); opacity: 1; } }
.animate-bounce-in { animation: bounce-in 0.3s ease-out; }
</style>
