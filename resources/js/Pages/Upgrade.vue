<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Crown, Sparkles } from 'lucide-vue-next';

const props = defineProps({
    midtransClientKey: String,
    snapJsUrl: {
        type: String,
        default: 'https://app.sandbox.midtrans.com/snap/snap.js',
    },
    proPrice: {
        type: Number,
        default: 49000,
    },
});

const page = usePage();
const flashError = computed(() => page.props.flash?.error ?? null);
const isProcessing = ref(false);

const formattedPrice = computed(() => {
    return new Intl.NumberFormat('id-ID').format(props.proPrice || 49000);
});

onMounted(() => {
    if (document.querySelector('script[data-midtrans-snap]')) {
        return;
    }

    const script = document.createElement('script');
    script.src = props.snapJsUrl;
    script.setAttribute('data-client-key', props.midtransClientKey ?? '');
    script.setAttribute('data-midtrans-snap', 'true');
    document.head.appendChild(script);
});

const triggerPayment = async () => {
    if (!window.snap) {
        alert('Layanan pembayaran sedang dimuat. Silakan coba klik sekali lagi.');
        return;
    }

    isProcessing.value = true;
    try {
        const response = await window.axios.post(route('payment.checkout'));
        const token = response.data.snap_token;
        const orderId = response.data.order_id;

        window.snap.pay(token, {
            onSuccess: function () {
                router.visit(route('payment.finish', { order_id: orderId }));
            },
            onPending: function () {
                alert('Menunggu pembayaran Anda diselesaikan...');
                isProcessing.value = false;
            },
            onError: function () {
                alert('Pembayaran gagal diproses. Silakan coba lagi.');
                isProcessing.value = false;
            },
            onClose: function () {
                isProcessing.value = false;
            },
        });
    } catch (error) {
        const errorMsg = error.response?.data?.error
            || error.response?.data?.message
            || error.message
            || 'Koneksi terputus.';
        alert('Gagal memanggil Midtrans: ' + errorMsg);
        isProcessing.value = false;
    }
};
</script>

<template>
    <Head title="Upgrade GuBah Pro" />

    <div class="min-h-screen bg-[#F8F9FA] font-sans text-slate-900">
        <div class="min-h-screen flex flex-col max-w-lg md:max-w-4xl mx-auto relative shadow-xl md:shadow-none">

            <header class="p-4 pt-6 md:px-8 md:pt-8">
                <Link
                    :href="route('dashboard')"
                    class="inline-flex items-center gap-2 p-2 md:px-3 text-[#35419C] hover:bg-slate-200/70 rounded-full md:rounded-xl transition"
                >
                    <ArrowLeft class="w-6 h-6 md:w-5 md:h-5" />
                    <span class="hidden md:inline text-sm font-semibold">Kembali ke Dashboard</span>
                </Link>
            </header>

            <div class="px-6 text-center mb-8 md:mb-10">
                <h1 class="text-[28px] md:text-4xl font-extrabold text-[#35419C] leading-tight">
                    Upgrade GuBah<br>Upgrade Inovasi!
                </h1>
                <p class="hidden md:block text-sm text-slate-500 mt-3 max-w-xl mx-auto">
                    Buka akses kalkulasi HPP presisi, proyeksi margin, strategi pemasaran, dan ekspor Cetak Biru PDF tanpa batas harian.
                </p>
            </div>

            <div v-if="flashError" class="px-6 md:px-8 mb-6">
                <div class="max-w-2xl mx-auto bg-red-50 border border-red-200 text-red-700 text-xs md:text-sm font-medium px-4 py-3 rounded-xl text-center">
                    {{ flashError }}
                </div>
            </div>

            <main class="px-6 md:px-8 flex-1 pb-12">
                <div class="space-y-5 md:space-y-0 md:grid md:grid-cols-2 md:gap-6 md:items-stretch">

                    <!-- CARD FREE -->
                    <div class="bg-white rounded-xl border border-[#35419C] p-6 md:p-8 shadow-sm flex flex-col items-center text-center">
                        <div class="flex items-center space-x-2 text-[#35419C] mb-1">
                            <CheckCircle2 class="w-8 h-8" />
                            <h2 class="text-3xl font-extrabold">Free</h2>
                        </div>
                        <p class="text-[#35419C] font-semibold text-sm mb-5">Resep dan Inovasi Dasar</p>

                        <ul class="text-left w-full space-y-2.5 mb-6 flex-1">
                            <li class="flex items-start text-sm text-[#35419C]">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                                Chat Inovasi (Batas 5x / Hari)
                            </li>
                            <li class="flex items-start text-sm text-[#35419C]">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                                Generate Resep & Langkah Dasar
                            </li>
                            <li class="flex items-start text-sm text-[#35419C]">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                                Tanpa Kalkulasi Finansial
                            </li>
                        </ul>

                        <Link
                            :href="route('dashboard')"
                            class="w-full py-3 bg-white border-2 border-[#35419C] text-[#35419C] font-bold rounded-xl hover:bg-indigo-50 transition"
                        >
                            Tetap dengan Free
                        </Link>
                    </div>

                    <!-- CARD PRO -->
                    <div class="bg-white rounded-xl border-2 border-orange-500 p-6 md:p-8 shadow-md flex flex-col items-center text-center relative overflow-hidden">
                        <Sparkles class="absolute -top-4 -right-4 w-20 h-20 text-orange-100 opacity-50" />

                        <div class="flex items-center space-x-2 text-orange-500 mb-1 relative z-10">
                            <Crown class="w-9 h-9" />
                            <h2 class="text-3xl font-extrabold">Pro</h2>
                        </div>
                        <p class="text-orange-500 font-semibold text-sm mb-5 relative z-10">Hitung HPP, Strategi Cuan, Cetak Biru</p>

                        <ul class="text-left w-full space-y-2.5 mb-6 flex-1 relative z-10">
                            <li class="flex items-start text-sm text-orange-600 font-medium">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                                Akses Chat Inovasi Tanpa Batas Harian
                            </li>
                            <li class="flex items-start text-sm text-orange-600 font-medium">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                                Kalkulator HPP & Proyeksi Margin
                            </li>
                            <li class="flex items-start text-sm text-orange-600 font-medium">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                                Cetak Biru Resep (Ekspor PDF)
                            </li>
                            <li class="flex items-start text-sm text-orange-600 font-medium">
                                <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                                AI Marketing & Rekomendasi Packaging
                            </li>
                        </ul>

                        <button
                            @click="triggerPayment"
                            :disabled="isProcessing"
                            class="w-full py-3.5 bg-orange-500 text-white font-bold rounded-xl shadow-md hover:bg-orange-600 transition flex justify-center items-center relative z-10 disabled:opacity-50"
                        >
                            <span v-if="isProcessing" class="mr-2 animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4"></span>
                            {{ isProcessing ? 'Memproses...' : `Upgrade Sekarang - Rp ${formattedPrice}` }}
                        </button>
                    </div>

                </div>

                <!-- Catatan & Disclaimer -->
                <div class="pt-6 md:pt-10 text-center space-y-4 md:max-w-2xl md:mx-auto">
                    <p class="text-xs md:text-sm text-slate-500 leading-relaxed">
                        Semua ide inovasi dan hitungan estimasi cuan (HPP) di GuBah Pro diracik secara otomatis oleh AI berdasarkan <strong class="text-slate-600">detail bahan dan informasi yang kamu masukkan</strong>. Semakin lengkap datamu, semakin akurat hasilnya. Gunakan hasil ini sebagai panduan awal dan tetap sesuaikan dengan kondisi pasar di daerahmu, ya!
                    </p>
                    <div class="bg-amber-50 p-3 md:p-4 rounded-lg border border-amber-100 text-left">
                        <p class="text-[10px] md:text-xs text-amber-700 leading-snug">
                            <strong>Perhatian Token AI:</strong> GuBah menggunakan teknologi Generative AI (Google Gemini). Walaupun akun PRO tidak memiliki batas limitasi resep harian dari sisi aplikasi, penggunaan Anda tetap tunduk pada Kebijakan Penggunaan Wajar (Fair Usage Policy) untuk mencegah penyalahgunaan. Sistem AI sewaktu-waktu bisa membatasi permintaan jika mendeteksi spam/traffic yang tidak wajar.
                        </p>
                    </div>
                </div>
            </main>

        </div>
    </div>
</template>