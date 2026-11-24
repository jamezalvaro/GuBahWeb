<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    materials: {
        type: Array,
        default: () => []
    },
    userRole: {
        type: String,
        required: true
    }
});

const isPremium = props.userRole === 'premium';

const defaultRow = { name: '', quantity: null, price: null };

const form = useForm({
    materials: props.materials.length >= 3 
        ? props.materials 
        : [{ ...defaultRow }, { ...defaultRow }, { ...defaultRow }]
});

function addRow() {
    form.materials.push({ ...defaultRow });
}

function removeRow(index) {
    if (form.materials.length > 3) {
        form.materials.splice(index, 1);
    }
}

function submit() {
    form.post(route('materials.store'));
}
</script>

<template>
    <Head title="Inventori Bahan Baku" />
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
            
            <header class="mb-8 border-b border-neutral-200 pb-5">
                <h1 class="text-2xl font-semibold tracking-tight text-neutral-900">
                    Bahan Baku Anda
                </h1>
                <p class="mt-2 text-sm text-neutral-600">
                    Masukkan minimal 3 bahan yang Anda miliki saat ini. Sistem akan merumuskan ide inovasi dari bahan-bahan tersebut.
                </p>
            </header>

            <form @submit.prevent="submit" class="space-y-6">
                
                <div class="border border-neutral-200 bg-neutral-50/50 p-1 md:p-6">
                    <div class="grid grid-cols-12 gap-4 mb-3 px-2 md:px-0 text-sm font-medium text-neutral-700 hidden md:grid">
                        <div :class="isPremium ? 'col-span-5' : 'col-span-10'">Nama Bahan</div>
                        <div v-if="isPremium" class="col-span-3">Kuantitas (Gram/Pcs)</div>
                        <div v-if="isPremium" class="col-span-3">Harga Beli (Rp)</div>
                        <div class="col-span-2 md:col-span-1 text-center">Aksi</div>
                    </div>

                    <div 
                        v-for="(item, index) in form.materials" 
                        :key="index"
                        class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start p-3 md:p-0 mb-4 md:mb-3 bg-white md:bg-transparent border md:border-0 border-neutral-200"
                    >
                        <div :class="isPremium ? 'md:col-span-5' : 'md:col-span-10'">
                            <label class="block text-xs font-medium text-neutral-500 mb-1 md:hidden">Nama Bahan</label>
                            <input 
                                v-model="item.name" 
                                type="text" 
                                placeholder="Cth: Tepung Terigu"
                                class="w-full border-neutral-300 focus:border-neutral-900 focus:ring-neutral-900 text-sm rounded-none"
                            >
                            <div v-if="form.errors[`materials.${index}.name`]" class="mt-1 text-xs text-red-600">
                                {{ form.errors[`materials.${index}.name`] }}
                            </div>
                        </div>

                        <template v-if="isPremium">
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-neutral-500 mb-1 md:hidden">Kuantitas</label>
                                <input 
                                    v-model="item.quantity" 
                                    type="number" 
                                    min="1"
                                    placeholder="1000"
                                    class="w-full border-neutral-300 focus:border-neutral-900 focus:ring-neutral-900 text-sm rounded-none"
                                >
                                <div v-if="form.errors[`materials.${index}.quantity`]" class="mt-1 text-xs text-red-600">
                                    {{ form.errors[`materials.${index}.quantity`] }}
                                </div>
                            </div>
                            
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-neutral-500 mb-1 md:hidden">Harga Beli (Rp)</label>
                                <input 
                                    v-model="item.price" 
                                    type="number" 
                                    min="1"
                                    placeholder="12000"
                                    class="w-full border-neutral-300 focus:border-neutral-900 focus:ring-neutral-900 text-sm rounded-none"
                                >
                                <div v-if="form.errors[`materials.${index}.price`]" class="mt-1 text-xs text-red-600">
                                    {{ form.errors[`materials.${index}.price`] }}
                                </div>
                            </div>
                        </template>

                        <div class="md:col-span-1 flex justify-end md:justify-center mt-2 md:mt-0">
                            <button 
                                type="button" 
                                @click="removeRow(index)"
                                :disabled="form.materials.length <= 3"
                                class="text-neutral-400 hover:text-red-600 transition-colors disabled:opacity-30"
                                title="Hapus Baris"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4">
                    <button 
                        type="button" 
                        @click="addRow"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-neutral-700 bg-white border border-neutral-300 hover:bg-neutral-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-neutral-900 transition-colors rounded-none"
                    >
                        + Tambah Bahan
                    </button>

                    <button 
                        type="submit" 
                        :disabled="form.processing"
                        class="inline-flex items-center px-6 py-2 border border-transparent text-sm font-medium text-white bg-neutral-900 hover:bg-neutral-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-neutral-900 transition-colors rounded-none disabled:opacity-50"
                    >
                        Generate Ide Inovasi
                    </button>
                </div>
                
                <div v-if="form.errors.materials" class="mt-4 p-3 bg-red-50 text-sm text-red-700 border border-red-200">
                    {{ form.errors.materials }}
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>