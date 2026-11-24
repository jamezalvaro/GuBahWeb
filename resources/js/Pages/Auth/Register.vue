<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';
import { Mail, User, Key, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);

const submit = () => {
    // Samakan konfirmasi dengan password agar UI tetap 1 input sesuai desain Anda
    form.password_confirmation = form.password; 
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register - GuBah" />
    <div class="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-6">
        <div class="w-full max-w-sm">
            
            <div class="text-center mb-10">
                <img src="/images/Logo with Text.png" alt="GuBah" class="h-10 mx-auto mb-4 object-contain" onerror="this.outerHTML='<h1 class=\'text-3xl font-extrabold text-[#35419C] mb-4\'>GuBah</h1>'" />
                <h2 class="text-2xl font-bold text-[#35419C]">Gabung Sekarang!</h2>
                <p class="text-slate-400 text-sm mt-1">Ayo gabung dan buat inovasi baru</p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Email -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <Mail class="h-5 w-5 text-slate-400" />
                        </div>
                        <input v-model="form.email" type="email" required placeholder="Namakamu@gmail.com"
                            class="block w-full pl-10 pr-3 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-700 focus:ring-[#35419C] focus:border-[#35419C] transition" />
                    </div>
                    <p v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</p>
                </div>

                <!-- Nama -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nama/Nama Usaha</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <User class="h-5 w-5 text-slate-400" />
                        </div>
                        <input v-model="form.name" type="text" required placeholder="@Namakamu"
                            class="block w-full pl-10 pr-3 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-700 focus:ring-[#35419C] focus:border-[#35419C] transition" />
                    </div>
                    <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <Key class="h-5 w-5 text-slate-400" />
                        </div>
                        <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required placeholder="••••••••"
                            class="block w-full pl-10 pr-10 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-700 focus:ring-[#35419C] focus:border-[#35419C] transition font-medium" />
                    </div>
                    <p v-if="form.errors.password" class="text-red-500 text-xs mt-1">{{ form.errors.password }}</p>
                </div>

                <button type="submit" :disabled="form.processing"
                    class="w-full mt-6 py-3.5 bg-[#35419C] text-white font-semibold rounded-xl text-center hover:bg-[#283280] transition disabled:opacity-50">
                    Gabung!
                </button>
                <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-[#35419C] transition">
                        <Eye v-if="!showPassword" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                </button>
            </form>

            <div class="mt-6">
                <div class="relative flex items-center py-2">
                    <div class="flex-grow border-t border-slate-200"></div>
                    <span class="flex-shrink-0 mx-4 text-xs font-medium text-slate-400">atau Masuk dengan</span>
                    <div class="flex-grow border-t border-slate-200"></div>
                </div>
                
                <div class="flex justify-center gap-4 mt-4">
                    <button @click="socialAlert" type="button" class="w-12 h-12 flex items-center justify-center bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-sm">
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" class="w-5 h-5" alt="Google" />
                    </button>
                    <button @click="socialAlert" type="button" class="w-12 h-12 flex items-center justify-center bg-slate-700 text-white rounded-xl hover:bg-slate-800 transition shadow-sm">
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.8 1.18-.19 2.29-.88 3.56-.81 1.7.1 2.87.82 3.65 2.11-3.21 1.9-2.73 6.07.45 7.42-.71 1.6-1.57 3.32-2.74 4.45zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.02 4.54-3.74 4.25z"/></svg>
                    </button>
                    <button @click="socialAlert" type="button" class="w-12 h-12 flex items-center justify-center bg-[#1877F2] text-white rounded-xl hover:bg-[#166fe5] transition shadow-sm">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </button>
                </div>
            </div>

            <div class="mt-8 text-center">
                <p class="text-sm text-slate-500">
                    Sudah bergabung ? 
                    <Link :href="route('login')" class="font-bold text-slate-700 hover:text-[#35419C]">Coba Masuk</Link>
                </p>
            </div>
        </div>
    </div>
</template>