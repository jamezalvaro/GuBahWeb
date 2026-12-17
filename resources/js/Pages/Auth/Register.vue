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
    form.password_confirmation = form.password; 
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

</script>

<template>
    <Head title="Register - GuBah" />
    
    <Transition 
        appear
        enter-active-class="transition-all duration-700 ease-out"
        enter-from-class="opacity-0 translate-y-8 sm:translate-y-0 sm:translate-x-12"
        enter-to-class="opacity-100 translate-y-0 sm:translate-x-0"
    >
        <div class="min-h-screen flex flex-col lg:flex-row relative overflow-hidden bg-slate-50">
            
            <!-- Sisi Kiri: Branding (Background Biru Solid) -->
            <div class="hidden lg:flex flex-col justify-center items-start lg:w-[55%] h-screen bg-[#35419C] px-20 xl:px-32 relative z-10">
                
                <img 
                    src="/images/Logo with Text.png" 
                    alt="GuBah" 
                    class="h-16 lg:h-20 mx-auto mb-8 object-contain object-left brightness-0 invert" 
                    onerror="this.outerHTML='<h1 class=\'text-4xl lg:text-5xl font-extrabold text-white tracking-tight mb-8\'>GuBah</h1>'" 
                />
                
                <h2 class="text-[40px] font-bold text-white leading-tight mb-6">
                    Zero Waste,<br> Inovasi Tanpa Batas
                </h2>
                
                <p class="text-indigo-100 text-sm font-medium leading-relaxed max-w-md">
                    Maksimalkan setiap sumber daya usaha menjadi produk siap jual. Hitung biaya produksi, tentukan margin, dan kembangkan bisnis UMKM Anda lebih cerdas bersama AI.
                </p>
                
                <!-- Dekorasi Background opsional (Elemen grafis halus agar tidak terlalu kosong) -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3"></div>
                <div class="absolute bottom-0 left-0 w-96 h-96 bg-black opacity-10 rounded-full blur-3xl translate-y-1/3 -translate-x-1/4"></div>
            </div>

            <!-- Sisi Kanan: Area Form (Background Putih Terang) -->
            <div class="flex-1 flex items-center justify-center p-6 lg:p-12 w-full z-0 bg-white lg:rounded-l-[40px] lg:-ml-10 shadow-[-10px_0_30px_rgba(0,0,0,0.05)] relative">
                
                <div class="w-full max-w-sm">
                    
                    <div class="text-center mb-10">
                        <img src="/images/Logo with Text.png" alt="GuBah" class="h-10 mx-auto mb-4 object-contain lg:hidden" onerror="this.outerHTML='<h1 class=\'text-3xl font-extrabold text-[#35419C] mb-4\'>GuBah</h1>'" />
                        <h2 class="text-2xl font-bold text-[#35419C]">Gabung Sekarang!</h2>
                        <p class="text-slate-500 text-sm mt-1">Ayo gabung dan buat inovasi baru</p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <Mail class="h-4 w-4 text-slate-400" />
                                </div>
                                <input v-model="form.email" type="email" required placeholder="Namakamu@gmail.com"
                                    class="block w-full pl-9 pr-3 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 text-sm focus:ring-[#35419C] focus:border-[#35419C] transition outline-none" />
                            </div>
                            <p v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama/Nama Usaha</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <User class="h-4 w-4 text-slate-400" />
                                </div>
                                <input v-model="form.name" type="text" required placeholder="@Namakamu"
                                    class="block w-full pl-9 pr-3 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 text-sm focus:ring-[#35419C] focus:border-[#35419C] transition outline-none" />
                            </div>
                            <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <Key class="h-4 w-4 text-slate-400" />
                                </div>
                                <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required placeholder="••••••••"
                                    class="block w-full pl-9 pr-10 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 text-sm focus:ring-[#35419C] focus:border-[#35419C] transition font-medium outline-none" />
                                
                                <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-[#35419C] transition">
                                        <Eye v-if="!showPassword" class="h-4 w-4" />
                                        <EyeOff v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="text-red-500 text-xs mt-1">{{ form.errors.password }}</p>
                        </div>

                        <!-- Menggunakan warna orange sesuai referensi tombol atau tetap biru -->
                        <button type="submit" :disabled="form.processing"
                            class="w-full mt-6 py-3.5 bg-[#35419C] text-white text-sm font-semibold rounded-xl text-center shadow-md shadow-orange-200/50 hover:bg-[#283280] transition disabled:opacity-50">
                            Gabung!
                        </button>
                    </form>

                    <div class="mt-8 text-center">
                        <p class="text-xs text-slate-500 font-medium">
                            Sudah bergabung ? 
                            <Link :href="route('login')" class="font-bold text-[#35419C] hover:text-[#283280]">Coba Masuk</Link>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>