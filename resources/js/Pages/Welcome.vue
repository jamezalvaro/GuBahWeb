<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Zero Waste, Inovasi Tanpa Batas" />
    
    <!-- Tambahkan z-0 di sini agar menjadi dasar tumpukan -->
    <div class="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-6 relative overflow-hidden z-0">
        
        <!-- Background Food Circle -->
        <!-- Ubah dari -z-10 menjadi z-0 agar tepat di atas warna dasar -->
        <div class="absolute top-0 w-full h-1/1 bg-slate-100 rounded-b-[100px] z-0 overflow-hidden">
            <!-- Pindahkan opacity ke dalam tag img -->
            <img src="/images/Background.png" alt="Food Background" class="w-full h-full object-contain object-top opacity-80" />
        </div>

        <!-- Konten Utama (Beri relative dan z-10 agar selalu ada di depan gambar) -->
        <div class="flex flex-col items-center mt-32 text-center relative z-10 w-full max-w-md">
            
            <!-- Logo GuBah -->
            <img src="/images/Logo with Text.png" alt="GuBah" class="h-20 mx-auto mb-8 object-contain" onerror="this.outerHTML='<h1 class=\'text-4xl font-extrabold text-[#35419C] tracking-tight mb-8\'>GuBah</h1>'" />
            
            <h2 class="text-3xl font-bold text-[#35419C] leading-snug mb-12">
                Zero Waste,<br>Inovasi Tanpa Batas
            </h2>

            <div class="w-full flex flex-col gap-4">
                <Link 
                    :href="route('register')" 
                    class="w-full py-3.5 bg-[#35419C] text-white font-semibold rounded-xl text-center shadow-lg shadow-indigo-200 hover:bg-[#283280] transition"
                >
                    Gabung Sekarang!
                </Link>
                <Link 
                    :href="route('login')" 
                    class="w-full py-3.5 text-[#35419C] font-semibold text-center hover:bg-slate-100 rounded-xl transition"
                >
                    Masuk ke Akun
                </Link>
            </div>
        </div>
    </div>
</template>