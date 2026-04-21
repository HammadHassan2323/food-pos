<script setup>
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    product: Object,
    categories: Array,
});

const form = reactive({
    category_id: props.product.category_id,
    name: props.product.name,
    description: props.product.description,
    price: props.product.price,
    image_path: props.product.image_path,
    stock_quantity: props.product.stock_quantity,
});

const updateProduct = () => {
    router.put(`/admin/products/${props.product.id}`, form, {
        onSuccess: () => router.visit('/admin/products'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-stone-100 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 md:px-6">
                <div>
                    <p class="text-sm uppercase tracking-[0.32em] text-orange-500">Admin Console</p>
                    <h1 class="mt-1 text-3xl font-semibold">Edit Product</h1>
                </div>
                <div class="flex items-center gap-3">
                    <a href="/admin/products" class="rounded-2xl border border-stone-200 px-4 py-2 text-sm font-medium text-stone-700">Back to Products</a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-2xl px-4 py-6 md:px-6">
            <form @submit.prevent="updateProduct" class="rounded-2xl bg-white p-6 shadow-sm">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-stone-700">Category</label>
                        <select v-model="form.category_id" class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3">
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700">Name</label>
                        <input v-model="form.name" required class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700">Price</label>
                        <input v-model="form.price" type="number" step="0.01" required class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700">Stock Quantity</label>
                        <input v-model="form.stock_quantity" type="number" required class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-stone-700">Image URL</label>
                        <input v-model="form.image_path" class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-stone-700">Description</label>
                        <textarea v-model="form.description" class="mt-1 w-full min-h-24 rounded-2xl border border-stone-200 px-4 py-3"></textarea>
                    </div>
                </div>
                <button type="submit" class="mt-6 rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white">Update Product</button>
            </form>
        </main>
    </div>
</template>
