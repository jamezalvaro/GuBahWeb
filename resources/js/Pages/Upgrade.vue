<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Crown, Sparkles, Check } from 'lucide-vue-next';

const props = defineProps({
    midtransClientKey: String
});

const isProcessing = ref(false);

// Suntikkan script Midtrans Snap saat halaman dimuat
onMounted(() => {
    const script = document.createElement('script');
    script.src = 'https://app.sandbox.midtrans.com/snap/snap.js';
    script.setAttribute('data-client-key', props.midtransClientKey);
    document.head.appendChild(script);
});

const triggerPayment = async () => {
    isProcessing.value = true;
    try {
        const response = await window.axios.post(route('payment.checkout'));
        const token = response.data.snap_token;
        
        // Buka Pop-up Midtrans
        window.snap.pay(token, {
            onSuccess: function(result){
                router.visit(route('payment.finish')); // Arahkan ke dashboard PRO
            },
            onPending: function(result){
                alert("Menunggu pembayaran Anda...");
                isProcessing.value = false;
            },
            onError: function(result){
                alert("Pembayaran gagal!");
                isProcessing.value = false;
            },
            onClose: function(){
                isProcessing.value = false;
            }
        });
    } catch (error) {
        // Tampilkan pesan error ASLI dari backend agar kita tahu penyebabnya
        const errorMsg = error.response?.data?.error || "Koneksi terputus.";
        alert("Gagal memanggil Midtrans: " + errorMsg);
        isProcessing.value = false;
    }
};
</script>

<template>
    <Head title="Upgrade GuBah Pro" />
    <div class="min-h-screen bg-[#F8F9FA] flex flex-col max-w-lg mx-auto relative shadow-xl font-sans">
        
        <!-- Header dengan Tombol Kembali (Desain Kiri Atas) -->
        <header class="p-4 pt-6">
            <Link :href="route('dashboard')" class="inline-flex p-2 text-[#35419C] hover:bg-slate-200 rounded-full transition">
                <ArrowLeft class="w-6 h-6" />
            </Link>
        </header>

        <!-- Judul -->
        <div class="px-6 text-center mb-8">
            <h1 class="text-[28px] font-extrabold text-[#35419C] leading-tight">
                Upgrade GuBah<br>Upgrade Inovasi!
            </h1>
        </div>

        <main class="px-6 space-y-5 flex-1 pb-10">
            
            <!-- CARD FREE -->
            <div class="bg-white rounded-xl border border-[#35419C] p-6 shadow-sm flex flex-col items-center text-center">
                <div class="flex items-center space-x-2 text-[#35419C] mb-1">
                    <CheckCircle2 class="w-8 h-8" />
                    <h2 class="text-3xl font-extrabold">Free</h2>
                </div>
                <p class="text-[#35419C] font-semibold text-sm mb-5">Resep dan Inovasi Dasar</p>
                
                <ul class="text-left w-full space-y-2 mb-6">
                    <li class="flex items-start text-sm text-[#35419C]">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                        Chat Inovasi (Batas 5x / Hari)
                    </li>
                    <li class="flex items-start text-sm text-[#35419C]">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                        Generate Resep & Langkah Dasar
                    </li>
                    <li class="flex items-start text-sm text-[#35419C]">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                        Tanpa Kalkulasi Finansial
                    </li>
                </ul>

                <Link :href="route('dashboard')" class="w-full py-3 bg-white border-2 border-[#35419C] text-[#35419C] font-bold rounded-xl hover:bg-indigo-50 transition">
                    Tetap dengan Free
                </Link>
            </div>

            <!-- CARD PRO -->
            <div class="bg-white rounded-xl border-2 border-orange-500 p-6 shadow-md flex flex-col items-center text-center relative overflow-hidden">
                <!-- Ornamen Latar -->
                <Sparkles class="absolute -top-4 -right-4 w-20 h-20 text-orange-100 opacity-50" />

                <div class="flex items-center space-x-2 text-orange-500 mb-1 relative z-10">
                    <Crown class="w-9 h-9" />
                    <h2 class="text-3xl font-extrabold">Pro</h2>
                </div>
                <p class="text-orange-500 font-semibold text-sm mb-5 relative z-10">Hitung HPP, Strategi Cuan, Cetak Biru</p>
                
                <ul class="text-left w-full space-y-2 mb-6 relative z-10">
                    <li class="flex items-start text-sm text-orange-600 font-medium">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                        Akses Chat Inovasi Tanpa Batas Harian
                    </li>
                    <li class="flex items-start text-sm text-orange-600 font-medium">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                        Kalkulator HPP & Proyeksi Margin
                    </li>
                    <li class="flex items-start text-sm text-orange-600 font-medium">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                        Cetak Biru Resep (Ekspor PDF)
                    </li>
                    <li class="flex items-start text-sm text-orange-600 font-medium">
                        <span class="mr-2 mt-1 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                        AI Marketing & Rekomendasi Packaging
                    </li>
                </ul>

                <button @click="triggerPayment" :disabled="isProcessing" class="w-full py-3.5 bg-orange-500 text-white font-bold rounded-xl shadow-lg hover:bg-orange-600 transition flex justify-center items-center relative z-10 disabled:opacity-50">
                    <span v-if="isProcessing" class="mr-2 animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4"></span>
                    {{ isProcessing ? 'Memproses...' : 'Upgrade Sekarang - Rp 49.000' }}
                </button>
            </div>
            
            <!-- Teks Peringatan Panjang di Bawah -->
            <div class="pt-4 text-center space-y-4">
                <p class="text-xs text-slate-500 leading-relaxed">
                    Semua ide inovasi dan hitungan estimasi cuan (HPP) di GuBah Pro diracik secara otomatis oleh AI berdasarkan <strong class="text-slate-600">detail bahan dan informasi yang kamu masukkan</strong>. Semakin lengkap datamu, semakin akurat hasilnya. Gunakan hasil ini sebagai panduan awal dan tetap sesuaikan dengan kondisi pasar di daerahmu, ya!
                </p>
                <!-- Peringatan Batasan AI -->
                <div class="bg-amber-50 p-3 rounded-lg border border-amber-100 text-left">
                    <p class="text-[10px] text-amber-700 leading-snug">
                        <strong>Perhatian Token AI:</strong> GuBah menggunakan teknologi Generative AI (Google Gemini). Walaupun akun PRO tidak memiliki batas limitasi resep harian dari sisi aplikasi, penggunaan Anda tetap tunduk pada Kebijakan Penggunaan Wajar (Fair Usage Policy) untuk mencegah penyalahgunaan. Sistem AI sewaktu-waktu bisa membatasi permintaan jika mendeteksi spam/traffic yang tidak wajar.
                    </p>
                </div>
            </div>

        </main>
    </div>
</template>