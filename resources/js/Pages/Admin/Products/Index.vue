<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    products: Array,
});

const currency = (value) =>
    new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(value ?? 0);

const selectedProducts = ref([]);
const showDeleteModal = ref(false);
const productToDelete = ref(null);

const isAllSelected = computed(() => props.products.length > 0 && selectedProducts.value.length === props.products.length);

const toggleSelectAll = () => {
    if (isAllSelected.value) {
        selectedProducts.value = [];
    } else {
        selectedProducts.value = props.products.map(p => p.id);
    }
};

const toggleSelect = (productId) => {
    const index = selectedProducts.value.indexOf(productId);
    if (index === -1) {
        selectedProducts.value.push(productId);
    } else {
        selectedProducts.value.splice(index, 1);
    }
};

const confirmDelete = (product) => {
    productToDelete.value = product;
    showDeleteModal.value = true;
};

const confirmBatchDelete = () => {
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (productToDelete.value) {
        router.delete(`/admin/products/${productToDelete.value.id}`);
    } else if (selectedProducts.value.length > 0) {
        router.delete('/admin/products/batch', {
            data: { ids: selectedProducts.value },
        });
    }
    showDeleteModal.value = false;
    productToDelete.value = null;
    selectedProducts.value = [];
};

const cancelDelete = () => {
    showDeleteModal.value = false;
    productToDelete.value = null;
};
</script>

<template>
    <div class="min-h-screen bg-stone-100 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 md:px-6">
                <div>
                    <p class="text-sm uppercase tracking-[0.32em] text-orange-500">Admin Console</p>
                    <h1 class="mt-1 text-3xl font-semibold">Products Management</h1>
                </div>
                <div class="flex items-center gap-3">
                    <a href="/admin" class="rounded-2xl border border-stone-200 px-4 py-2 text-sm font-medium text-stone-700">Back to Admin</a>
                    <a href="/admin/products/create" class="rounded-2xl bg-orange-500 px-4 py-2 text-sm font-medium text-white">Add Product</a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 md:px-6">
            <div v-if="products.length === 0" class="text-center py-12">
                <p class="text-stone-500">No products found.</p>
                <a href="/admin/products/create" class="mt-4 inline-block rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white">Create First Product</a>
            </div>
            <div v-else>
                <div class="mb-4 flex items-center gap-4 rounded-2xl bg-white px-4 py-3 shadow-sm">
                    <label class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            :checked="isAllSelected"
                            :indeterminate="selectedProducts.length > 0 && selectedProducts.length < products.length"
                            class="h-5 w-5 rounded border-stone-300 text-orange-500 focus:ring-orange-500"
                            @change="toggleSelectAll"
                        />
                        <span class="text-sm font-medium text-stone-700">Select All</span>
                    </label>
                    <span v-if="selectedProducts.length > 0" class="text-sm font-medium text-orange-800">{{ selectedProducts.length }} selected</span>
                    <button v-if="selectedProducts.length > 0" type="button" class="ml-auto rounded-2xl bg-red-500 px-4 py-2 text-sm font-semibold text-white hover:bg-red-600" @click="confirmBatchDelete">
                        Delete Selected
                    </button>
                </div>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <article v-for="product in products" :key="product.id" class="rounded-2xl bg-white p-6 shadow-sm" :class="{ 'ring-2 ring-orange-500': selectedProducts.includes(product.id) }">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    :checked="selectedProducts.includes(product.id)"
                                    class="mt-1 h-5 w-5 rounded border-stone-300 text-orange-500 focus:ring-orange-500"
                                    @change="toggleSelect(product.id)"
                                />
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold">{{ product.name }}</h3>
                                    <p class="text-sm text-stone-500">{{ product.category?.name }}</p>
                                    <p class="mt-2 text-sm">{{ product.description }}</p>
                                    <p class="mt-2 font-semibold text-orange-500">{{ currency(product.price) }}</p>
                                    <p class="text-sm text-stone-500">Stock: {{ product.stock_quantity }}</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <a :href="`/admin/products/${product.id}/edit`" class="rounded-2xl bg-blue-500 px-3 py-1 text-xs font-semibold text-white text-center">Edit</a>
                                <button type="button" class="rounded-2xl bg-red-500 px-3 py-1 text-xs font-semibold text-white" @click="confirmDelete(product)">Delete</button>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </main>

        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="cancelDelete">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xl font-semibold text-stone-900">Confirm Delete</h3>
                        <p class="mt-1 text-sm text-stone-500">
                            {{ productToDelete ? `Are you sure you want to delete "${productToDelete.name}"?` : `Are you sure you want to delete ${selectedProducts.length} selected product(s)?` }}
                        </p>
                    </div>
                </div>
                <p class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-600">
                    This action cannot be undone.
                </p>
                <div class="mt-6 flex gap-3">
                    <button type="button" class="flex-1 rounded-2xl border border-stone-200 px-4 py-3 font-semibold text-stone-700 hover:bg-stone-50" @click="cancelDelete">
                        Cancel
                    </button>
                    <button type="button" class="flex-1 rounded-2xl bg-red-500 px-4 py-3 font-semibold text-white hover:bg-red-600" @click="executeDelete">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
