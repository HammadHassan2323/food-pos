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
    <div class="min-h-screen bg-stone-100 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 md:px-6">
                <div><p class="text-sm uppercase tracking-[0.32em] text-orange-500">Admin Console</p><h1 class="mt-1 text-3xl font-semibold">Restaurant Management</h1></div>
                <div class="flex items-center gap-3">
                    <a href="/pos" class="rounded-2xl border border-stone-200 px-4 py-2 text-sm font-medium text-stone-700">Open POS</a>
                    <button type="button" class="rounded-2xl bg-stone-950 px-4 py-2 text-sm font-medium text-white" @click="logout">Logout</button>
                </div>
            </div>
        </header>

        <main class="mx-auto grid max-w-7xl gap-6 px-4 py-6 md:px-6 xl:grid-cols-2">
            <div v-if="page.props.flash?.success" class="col-span-full rounded-2xl bg-emerald-50 border border-emerald-200 px-6 py-4"><p class="text-sm font-medium text-emerald-800">{{ page.props.flash.success.message }}</p></div>

            <!-- Settings -->
            <section class="rounded-[2rem] bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold">Restaurant Settings</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Restaurant Name</span><input v-model="settingsForm.site_name" placeholder="e.g. Burger Point" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Primary Phone</span><input v-model="settingsForm.phone_primary" placeholder="+92 300 1234567" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Secondary Phone</span><input v-model="settingsForm.phone_secondary" placeholder="Optional" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2 md:col-span-2"><span class="text-sm font-medium text-stone-700">Address</span><input v-model="settingsForm.address" placeholder="Branch address" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2 md:col-span-2"><span class="text-sm font-medium text-stone-700">Logo URL</span><input v-model="settingsForm.logo_path" placeholder="Full image URL" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2 md:col-span-2"><span class="text-sm font-medium text-stone-700">Receipt Footer</span><input v-model="settingsForm.receipt_footer_message" placeholder="Message on receipts" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Tax Rate (%)</span><input v-model="settingsForm.tax_rate" type="number" step="0.01" class="rounded-2xl border border-stone-200 px-4 py-3"></label>
                </div>
                <button type="button" class="mt-4 rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white" @click="saveSettings">Save Settings</button>
            </section>

            <!-- Products -->
            <section class="rounded-[2rem] bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold">Add Product</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <select v-model="productForm.category_id" class="rounded-2xl border border-stone-200 px-4 py-3"><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    <input v-model="productForm.name" placeholder="Product name" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="productForm.price" type="number" step="0.01" placeholder="Price" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="productForm.stock_quantity" type="number" placeholder="Stock" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="productForm.image_path" placeholder="Image URL" class="rounded-2xl border border-stone-200 px-4 py-3 md:col-span-2">
                    <textarea v-model="productForm.description" placeholder="Description" class="min-h-24 rounded-2xl border border-stone-200 px-4 py-3 md:col-span-2"></textarea>
                </div>
                <button type="button" class="mt-4 rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white" @click="createProduct">Save Product</button>

                <div class="mt-6 space-y-3">
                    <div class="mb-3 flex items-center justify-between rounded-xl bg-orange-50 px-3 py-2 border border-orange-200"><span class="text-sm font-medium text-orange-800">{{ selectedProducts.length }} selected</span><button v-if="selectedProducts.length > 0" type="button" class="rounded-xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmBatchDelete('product')">Delete Selected</button></div>
                    <article v-for="product in products" :key="product.id" class="rounded-2xl border border-stone-200 px-4 py-3" :class="{'border-orange-500 bg-orange-50':selectedProducts.includes(product.id)}">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" :checked="selectedProducts.includes(product.id)" class="h-5 w-5 rounded border-stone-300 text-orange-500" @change="toggleSelect('products', product.id)">
                                <div><h3 class="font-semibold">{{ product.name }}</h3><p class="text-sm text-stone-500">{{ product.category?.name }} • Stock {{ product.stock_quantity }}</p></div>
                            </div>
                            <div class="flex items-center gap-2"><p class="font-semibold text-orange-500">{{ currency(product.price) }}</p><button type="button" class="rounded-2xl bg-blue-500 px-3 py-1 text-xs font-semibold text-white" @click="openEditProduct(product)">Edit</button><button type="button" class="rounded-2xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmDelete('product', product)">Delete</button></div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Deals -->
            <section class="rounded-[2rem] bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold">Create Deal</h2>
                <div class="mt-5 grid gap-4">
                    <input v-model="dealForm.name" placeholder="Deal name" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <textarea v-model="dealForm.description" placeholder="Deal description" class="min-h-20 rounded-2xl border border-stone-200 px-4 py-3"></textarea>
                    <input v-model="dealForm.price" type="number" step="0.01" placeholder="Deal price" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <label class="flex items-center gap-3 rounded-2xl border border-stone-200 px-4 py-3 text-sm text-stone-600"><input v-model="dealForm.is_active" type="checkbox"><span>Deal is active</span></label>
                    <div class="space-y-3 rounded-2xl bg-stone-50 p-4">
                        <div v-for="(item, index) in dealForm.items" :key="index" class="grid gap-3 md:grid-cols-[1fr_100px_40px]">
                            <select v-model="item.product_id" class="rounded-2xl border border-stone-200 px-4 py-3"><option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                            <input v-model="item.quantity" type="number" min="1" class="rounded-2xl border border-stone-200 px-4 py-3">
                            <button type="button" class="rounded-2xl bg-red-500 px-2 py-3 text-white font-semibold" @click="dealForm.items.splice(index, 1)">×</button>
                        </div>
                        <button type="button" class="rounded-2xl border border-dashed border-orange-300 px-4 py-3 text-sm font-medium text-orange-500" @click="addDealLine">Add Another Item</button>
                    </div>
                </div>
                <button type="button" class="mt-4 rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white" @click="createDeal">Save Deal</button>

                <div class="mt-6 space-y-3">
                    <div class="mb-3 flex items-center justify-between rounded-xl bg-orange-50 px-3 py-2 border border-orange-200"><span class="text-sm font-medium text-orange-800">{{ selectedDeals.length }} selected</span><button v-if="selectedDeals.length > 0" type="button" class="rounded-xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmBatchDelete('deal')">Delete Selected</button></div>
                    <article v-for="deal in deals" :key="deal.id" class="rounded-2xl border border-stone-200 px-4 py-3" :class="{'border-orange-500 bg-orange-50':selectedDeals.includes(deal.id)}">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" :checked="selectedDeals.includes(deal.id)" class="mt-1 h-5 w-5 rounded border-stone-300 text-orange-500" @change="toggleSelect('deals', deal.id)">
                                <div><h3 class="font-semibold">{{ deal.name }}</h3><p class="text-sm text-stone-500">{{ deal.description }}</p><p class="mt-2 text-xs uppercase tracking-[0.2em] text-stone-400">{{ deal.items.map(i=>`${i.quantity}x ${i.product?.name}`).join(', ') }}</p></div>
                            </div>
                            <div class="flex flex-col items-end gap-2"><span class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-600">{{ currency(deal.price) }}</span><div class="flex gap-1"><button type="button" class="rounded-2xl bg-blue-500 px-2 py-1 text-xs font-semibold text-white" @click="openEditDeal(deal)">Edit</button><button type="button" class="rounded-2xl bg-red-500 px-2 py-1 text-xs font-semibold text-white" @click="confirmDelete('deal', deal)">Delete</button></div></div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Users -->
            <section class="rounded-[2rem] bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold">Users</h2>
                <div class="mt-5 grid gap-4">
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Full Name</span><input v-model="userForm.name" placeholder="Enter full name" class="w-full rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Email</span><input v-model="userForm.email" placeholder="Enter email" class="w-full rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Role</span><select v-model="userForm.role" class="w-full rounded-2xl border border-stone-200 px-4 py-3"><option value="staff">Staff</option><option value="admin">Admin</option></select></label>
                    <label class="grid gap-2"><span class="text-sm font-medium text-stone-700">Password</span><input v-model="userForm.password" type="password" placeholder="Enter password" class="w-full rounded-2xl border border-stone-200 px-4 py-3"></label>
                    <button type="button" class="rounded-2xl bg-stone-950 px-5 py-3 font-semibold text-white" @click="createUser">Create User</button>
                    <div v-if="page.props.errors && Object.keys(page.props.errors).length" class="space-y-2 rounded-2xl bg-rose-50 p-4 text-sm text-rose-700"><p v-for="(m,f) in page.props.errors" :key="f">{{ m }}</p></div>
                    <div class="space-y-2">
                        <div class="mb-3 flex items-center justify-between rounded-xl bg-orange-50 px-3 py-2 border border-orange-200"><span class="text-sm font-medium text-orange-800">{{ selectedUsers.length }} selected</span><button v-if="selectedUsers.length > 0" type="button" class="rounded-xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmBatchDelete('user')">Delete Selected</button></div>
                        <article v-for="user in users" :key="user.id" class="rounded-2xl border border-stone-200 px-4 py-3" :class="{'border-orange-500 bg-orange-50':selectedUsers.includes(user.id)}">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <input type="checkbox" :checked="selectedUsers.includes(user.id)" class="h-5 w-5 rounded border-stone-300 text-orange-500" @change="toggleSelect('users', user.id)">
                                    <div><p class="font-medium">{{ user.name }}</p><p class="text-sm text-stone-500">{{ user.email }} • {{ user.role }}</p></div>
                                </div>
                                <div class="flex gap-1"><button type="button" class="rounded-2xl bg-blue-500 px-2 py-1 text-xs font-semibold text-white" @click="openEditUser(user)">Edit</button><button type="button" class="rounded-2xl px-2 py-1 text-xs font-semibold text-white" :class="canDeleteUser(user)?'bg-red-500 hover:bg-red-600':'bg-stone-400 cursor-not-allowed'" :disabled="!canDeleteUser(user)" @click="confirmDelete('user', user)">Delete</button></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Tables -->
            <section class="rounded-[2rem] bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold">Dining Tables</h2>
                <div class="mt-5 grid gap-4">
                    <input v-model="tableForm.name" placeholder="Table name" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="tableForm.seats" type="number" min="1" placeholder="Seats" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <label class="flex items-center gap-3 rounded-2xl border border-stone-200 px-4 py-3 text-sm text-stone-600"><input v-model="tableForm.is_active" type="checkbox"><span>Table is active</span></label>
                    <button type="button" class="rounded-2xl bg-stone-950 px-5 py-3 font-semibold text-white" @click="createTable">Create Table</button>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="col-span-full mb-3 flex items-center justify-between rounded-xl bg-orange-50 px-3 py-2 border border-orange-200"><span class="text-sm font-medium text-orange-800">{{ selectedTables.length }} selected</span><button v-if="selectedTables.length > 0" type="button" class="rounded-xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmBatchDelete('table')">Delete Selected</button></div>
                        <article v-for="table in tables" :key="table.id" class="rounded-2xl border border-stone-200 px-4 py-3" :class="{'border-orange-500 bg-orange-50':selectedTables.includes(table.id)}">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <input type="checkbox" :checked="selectedTables.includes(table.id)" class="h-5 w-5 rounded border-stone-300 text-orange-500" @change="toggleSelect('tables', table.id)">
                                    <div><p class="font-medium">{{ table.name }}</p><p class="text-sm text-stone-500">{{ table.seats }} seats • {{ table.is_active ? 'Active' : 'Hidden' }}</p></div>
                                </div>
                                <div class="flex gap-1"><button type="button" class="rounded-2xl bg-blue-500 px-2 py-1 text-xs font-semibold text-white" @click="openEditTable(table)">Edit</button><button type="button" class="rounded-2xl bg-red-500 px-2 py-1 text-xs font-semibold text-white" @click="confirmDelete('table', table)">Delete</button></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <!-- Edit Product Modal -->
        <div v-if="editingProduct" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4"><div><p class="text-sm uppercase tracking-[0.3em] text-orange-500">Edit Product</p><h2 class="mt-2 text-2xl font-semibold text-stone-900">Update {{ editingProduct.name }}</h2></div><button type="button" class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-500" @click="editingProduct = null">Close</button></div>
                <div class="mt-6 grid gap-4 md:grid-cols-2">
                    <select v-model="editProductForm.category_id" class="rounded-2xl border border-stone-200 px-4 py-3"><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    <input v-model="editProductForm.name" placeholder="Product name" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="editProductForm.price" type="number" step="0.01" placeholder="Price" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="editProductForm.stock_quantity" type="number" placeholder="Stock quantity" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="editProductForm.image_path" placeholder="Image URL" class="rounded-2xl border border-stone-200 px-4 py-3 md:col-span-2">
                    <textarea v-model="editProductForm.description" placeholder="Description" class="min-h-24 rounded-2xl border border-stone-200 px-4 py-3 md:col-span-2"></textarea>
                </div>
                <button type="button" class="mt-4 w-full rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white" @click="updateProduct">Update Product</button>
            </div>
        </div>

        <!-- Edit Deal Modal -->
        <div v-if="editingDeal" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4"><div><p class="text-sm uppercase tracking-[0.3em] text-orange-500">Edit Deal</p><h2 class="mt-2 text-2xl font-semibold text-stone-900">Update {{ editingDeal.name }}</h2></div><button type="button" class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-500" @click="editingDeal = null">Close</button></div>
                <div class="mt-6 grid gap-4">
                    <input v-model="editDealForm.name" placeholder="Deal name" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <textarea v-model="editDealForm.description" placeholder="Deal description" class="min-h-20 rounded-2xl border border-stone-200 px-4 py-3"></textarea>
                    <input v-model="editDealForm.price" type="number" step="0.01" placeholder="Deal price" class="rounded-2xl border border-stone-200 px-4 py-3">
                    <label class="flex items-center gap-3 rounded-2xl border border-stone-200 px-4 py-3 text-sm text-stone-600"><input v-model="editDealForm.is_active" type="checkbox"><span>Deal is active</span></label>
                    <div class="space-y-3 rounded-2xl bg-stone-50 p-4">
                        <div v-for="(item, index) in editDealForm.items" :key="index" class="grid gap-3 md:grid-cols-[1fr_100px_40px]">
                            <select v-model="item.product_id" class="rounded-2xl border border-stone-200 px-4 py-3"><option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                            <input v-model="item.quantity" type="number" min="1" class="rounded-2xl border border-stone-200 px-4 py-3">
                            <button type="button" class="rounded-2xl bg-red-500 px-2 py-3 text-white font-semibold" @click="editDealForm.items.splice(index, 1)">×</button>
                        </div>
                        <button type="button" class="rounded-2xl border border-dashed border-orange-300 px-4 py-3 text-sm font-medium text-orange-500" @click="addEditDealLine">Add Another Item</button>
                    </div>
                </div>
                <button type="button" class="mt-4 w-full rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white" @click="updateDeal">Update Deal</button>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div v-if="editingUser" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4"><div><p class="text-sm uppercase tracking-[0.3em] text-orange-500">Edit User</p><h2 class="mt-2 text-2xl font-semibold text-stone-900">Update {{ editingUser.name }}</h2></div><button type="button" class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-500" @click="editingUser = null">Close</button></div>
                <div class="mt-6 space-y-4">
                    <input v-model="editUserForm.name" placeholder="Full name" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="editUserForm.email" placeholder="Email" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <select v-model="editUserForm.role" class="w-full rounded-2xl border border-stone-200 px-4 py-3"><option value="staff">Staff</option><option value="admin">Admin</option></select>
                    <input v-model="editUserForm.password" type="password" placeholder="New password (leave blank)" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                </div>
                <button type="button" class="mt-4 w-full rounded-2xl bg-stone-950 px-5 py-3 font-semibold text-white" @click="updateUser">Update User</button>
            </div>
        </div>

        <!-- Edit Table Modal -->
        <div v-if="editingTable" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 px-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4"><div><p class="text-sm uppercase tracking-[0.3em] text-orange-500">Edit Table</p><h2 class="mt-2 text-2xl font-semibold text-stone-900">Update {{ editingTable.name }}</h2></div><button type="button" class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-500" @click="editingTable = null">Close</button></div>
                <div class="mt-6 space-y-4">
                    <input v-model="editTableForm.name" placeholder="Table name" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <input v-model="editTableForm.seats" type="number" min="1" placeholder="Seats" class="w-full rounded-2xl border border-stone-200 px-4 py-3">
                    <label class="flex items-center gap-3 rounded-2xl border border-stone-200 px-4 py-3 text-sm text-stone-600"><input v-model="editTableForm.is_active" type="checkbox"><span>Table is active</span></label>
                </div>
                <button type="button" class="mt-4 w-full rounded-2xl bg-stone-950 px-5 py-3 font-semibold text-white" @click="updateTable">Update Table</button>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="cancelDelete">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-red-100"><svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg></div>
                    <div><h3 class="text-xl font-semibold text-stone-900">Confirm Delete</h3><p class="mt-1 text-sm text-stone-500">{{ getDeleteMessage() }}</p></div>
                </div>
                <p class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-600">This action cannot be undone.</p>
                <div class="mt-6 flex gap-3">
                    <button type="button" class="flex-1 rounded-2xl border border-stone-200 px-4 py-3 font-semibold text-stone-700" @click="cancelDelete">Cancel</button>
                    <button type="button" class="flex-1 rounded-2xl bg-red-500 px-4 py-3 font-semibold text-white" @click="executeDelete">Delete</button>
                </div>
            </div>
        </div>

        <!-- Success Modal -->
        <div v-if="showSuccessModal || showSaveSuccess" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="closeSuccessModal">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl animate-bounce-in">
                <div class="flex flex-col items-center text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-green-100"><svg class="h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg></div>
                    <h3 class="mt-4 text-xl font-semibold text-stone-900">Success!</h3>
                    <p class="mt-2 text-sm text-stone-500">{{ successMessage }}</p>
                    <button type="button" class="mt-6 w-full rounded-2xl bg-green-500 px-4 py-3 font-semibold text-white hover:bg-green-600" @click="closeSuccessModal">OK</button>
                </div>
            </div>
        </div>
    </div>
</template>

<style>
@keyframes bounce-in { 0% { transform: scale(0.5); opacity: 0; } 50% { transform: scale(1.1); } 100% { transform: scale(1); opacity: 1; } }
.animate-bounce-in { animation: bounce-in 0.3s ease-out; }
</style>