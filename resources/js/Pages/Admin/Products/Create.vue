<script setup>
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    categories: Array,
});

const form = reactive({
    category_id: '',
    name: '',
    description: '',
    price: '',
    image_path: '',
    stock_quantity: 0,
});

const showNewCategoryModal = ref(false);
const newCategoryName = ref('');

const createNewCategory = () => {
    if (!newCategoryName.value.trim()) return;

    router.post('/admin/categories', { name: newCategoryName.value }, {
        preserveState: true,
        onSuccess: (page) => {
            // Add new category to local list
            const newCat = page.props.categories.find(c => c.name === newCategoryName.value);
            if (newCat && props.categories) {
                props.categories.push(newCat);
            }
            form.category_id = newCat?.id || '';
            showNewCategoryModal.value = false;
            newCategoryName.value = '';
            successMessage.value = 'New category created!';
            setTimeout(() => successMessage.value = '', 2000);
        },
    });
};


const successMessage = ref('');

const createProduct = () => {
    router.post('/admin/products', form, {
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
                    <h1 class="mt-1 text-3xl font-semibold">Create Product</h1>
                </div>
                <div class="flex items-center gap-3">
                    <a href="/admin/products" class="rounded-2xl border border-stone-200 px-4 py-2 text-sm font-medium text-stone-700">Back to Products</a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-2xl px-4 py-6 md:px-6">
            <form @submit.prevent="createProduct" class="rounded-2xl bg-white p-6 shadow-sm">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-stone-700">Category</label>
                        <div class="relative">
                            <select v-model="form.category_id" class="mt-1 w-full rounded-2xl border border-stone-200 px-4 py-3 pr-24">
                                <option value="">Select category</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                                <option value="new-category">+ Add another item</option>
                            </select>
                            <button v-if="form.category_id === 'new-category'" type="button" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-orange-500 px-3 py-1 text-xs font-semibold text-white" @click="showNewCategoryModal = true">New</button>
                        </div>
                        <div v-if="showNewCategoryModal" class="mt-2 p-3 bg-orange-50 rounded-xl">
                            <input v-model="newCategoryName" placeholder="New category name" class="w-full p-2 border rounded-lg">
                            <div class="flex gap-2 mt-2">
                                <button type="button" class="flex-1 bg-green-500 text-white p-2 rounded-lg text-sm" @click="createNewCategory">Create</button>
                                <button type="button" class="flex-1 bg-gray-500 text-white p-2 rounded-lg text-sm" @click="showNewCategoryModal = false; form.category_id = ''">Cancel</button>
                            </div>
                        </div>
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
                <button type="submit" class="mt-6 rounded-2xl bg-orange-500 px-5 py-3 font-semibold text-white">Create Product</button>
            </form>
        </main>
    </div>
</template>
