<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Eye, EyeOff, KeyRound, CheckCircle } from 'lucide-vue-next';

const form = useForm({
    password: '',
    password_confirmation: ''
});

const showPass1 = ref(false);
const showPass2 = ref(false);

const submit = () => {
    form.post(route('settings.update_password'), {
        onSuccess: () => alert('Sandi berhasil diubah!')
    });
};
</script>

<template>
    <Head title="Ganti Sandi Baru" />
    <div class="min-h-screen bg-slate-50 flex flex-col max-w-lg mx-auto relative shadow-xl">
        <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 flex items-center">
            <Link :href="route('settings')" class="p-2 mr-2 text-slate-500 hover:text-[#35419C] bg-slate-100 rounded-full transition">
                <ArrowLeft class="w-5 h-5" />
            </Link>
            <h1 class="text-xl font-extrabold text-[#35419C]">Buat Sandi Baru</h1>
        </header>

        <main class="p-4 mt-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <div class="w-12 h-12 bg-indigo-50 text-[#35419C] rounded-full flex items-center justify-center mb-6">
                    <KeyRound class="w-6 h-6" />
                </div>
                <form @submit.prevent="submit" class="space-y-5">
                    
                    <!-- Sandi Baru -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Sandi Baru</label>
                        <div class="relative flex items-center">
                            <input v-model="form.password" :type="showPass1 ? 'text' : 'password'" required class="w-full border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm py-3 px-4 pr-12">
                            <button type="button" @click="showPass1 = !showPass1" class="absolute right-3 text-slate-400 hover:text-[#35419C]">
                                <Eye v-if="!showPass1" class="w-5 h-5" />
                                <EyeOff v-else class="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    <!-- Konfirmasi Sandi Baru -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Konfirmasi Sandi Baru</label>
                        <div class="relative flex items-center">
                            <input v-model="form.password_confirmation" :type="showPass2 ? 'text' : 'password'" required class="w-full border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm py-3 px-4 pr-12">
                            <button type="button" @click="showPass2 = !showPass2" class="absolute right-3 text-slate-400 hover:text-[#35419C]">
                                <Eye v-if="!showPass2" class="w-5 h-5" />
                                <EyeOff v-else class="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    <p v-if="form.errors.password" class="text-xs text-red-500 font-medium">{{ form.errors.password }}</p>

                    <button type="submit" :disabled="form.processing" class="w-full mt-4 bg-[#35419C] hover:bg-[#283280] text-white font-bold py-3.5 rounded-xl transition flex justify-center items-center shadow-md">
                        <CheckCircle class="w-5 h-5 mr-2" /> Konfirmasi & Simpan
                    </button>
                </form>
            </div>
        </main>
    </div>
</template>