<script setup>
const props = defineProps({
    product: Object,
});

const currency = (value) =>
    new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(value ?? 0);
</script>

<template>
    <div class="min-h-screen bg-stone-100 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 md:px-6">
                <div>
                    <p class="text-sm uppercase tracking-[0.32em] text-orange-500">Admin Console</p>
                    <h1 class="mt-1 text-3xl font-semibold">Product Details</h1>
                </div>
                <div class="flex items-center gap-3">
                    <a href="/admin/products" class="rounded-2xl border border-stone-200 px-4 py-2 text-sm font-medium text-stone-700">Back to Products</a>
                    <a :href="`/admin/products/${product.id}/edit`" class="rounded-2xl bg-orange-500 px-4 py-2 text-sm font-medium text-white">Edit Product</a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-2xl px-4 py-6 md:px-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="text-2xl font-semibold">{{ product.name }}</h2>
                <p class="mt-2 text-stone-500">{{ product.category?.name }}</p>
                <p class="mt-4 text-lg font-semibold text-orange-500">{{ currency(product.price) }}</p>
                <p class="mt-2 text-stone-700">{{ product.description }}</p>
                <p class="mt-4 text-sm text-stone-500">Stock Quantity: {{ product.stock_quantity }}</p>
                <div v-if="product.image_path" class="mt-4">
                    <img :src="product.image_path" :alt="product.name" class="w-full max-w-sm rounded-2xl">
                </div>
            </div>
        </main>
    </div>
</template>
