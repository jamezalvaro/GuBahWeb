<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

defineProps({
    status: { type: String, required: false },
});

const form = useForm({ email: '' });

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Lupa Password - GuBah" />
    <div class="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-6">
        <div class="w-full max-w-sm">
            
            <div class="text-center mb-10">
                <img src="/images/Logo with Text.png" alt="GuBah" class="h-10 mx-auto mb-4 object-contain" onerror="this.outerHTML='<h1 class=\'text-3xl font-extrabold text-[#35419C] mb-4\'>GuBah</h1>'" />
                <h2 class="text-2xl font-bold text-[#35419C]">Lupa Password?</h2>
                <p class="text-slate-500 text-sm mt-2 font-medium leading-relaxed">
                    Jangan khawatir! Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk membuat password baru.
                </p>
            </div>

            <div v-if="status" class="mb-4 font-medium text-sm text-green-600 bg-green-50 p-3 rounded-lg border border-green-200 text-center">
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <Mail class="h-5 w-5 text-slate-400" />
                        </div>
                        <input v-model="form.email" type="email" required placeholder="Namakamu@gmail.com"
                            class="block w-full pl-10 pr-3 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-700 focus:ring-[#35419C] focus:border-[#35419C] transition font-medium" />
                    </div>
                    <p v-if="form.errors.email" class="text-red-500 text-xs mt-1 font-medium">{{ form.errors.email }}</p>
                </div>

                <button type="submit" :disabled="form.processing"
                    class="w-full mt-4 py-3.5 bg-[#35419C] text-white font-semibold rounded-xl text-center hover:bg-[#283280] transition disabled:opacity-50">
                    Kirim Tautan Reset
                </button>
                
                <div class="mt-4 text-center">
                    <Link :href="route('login')" class="text-sm font-bold text-slate-500 hover:text-[#35419C] transition">
                        Kembali ke Login
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>