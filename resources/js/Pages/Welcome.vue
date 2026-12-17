<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ChefHat,
    Calculator,
    Leaf,
    CheckCircle2,
    Crown,
    Sparkles,
    Send,
    FileText,
} from 'lucide-vue-next';
import WelcomeDemoPreview from '@/Components/WelcomeDemoPreview.vue';

const props = defineProps({
    proPrice: {
        type: Number,
        default: 49000,
    },
});

const formattedProPrice = computed(() => {
    return new Intl.NumberFormat('id-ID').format(props.proPrice || 49000);
});

const contactSent = ref(false);
const contactForm = useForm({
    name: '',
    email: '',
    message: '',
});

const submitContact = () => {
    contactSent.value = true;
    contactForm.reset();
    setTimeout(() => {
        contactSent.value = false;
    }, 5000);
};
</script>

<template>
    <Head title="GuBah — Zero Waste, Inovasi Tanpa Batas" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-900 overflow-x-hidden">

        <!-- NAVBAR RINGKAS -->
        <nav class="bg-[#35419C] border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
                <img
                    src="/images/Logo with Text.png"
                    alt="GuBah"
                    class="h-8 object-contain brightness-0 invert"
                    onerror="this.outerHTML='<span class=\'text-xl font-extrabold text-white tracking-tight\'>GuBah</span>'"
                />
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('login')"
                        class="text-sm font-semibold text-indigo-100 hover:text-white px-3 py-2 transition"
                    >
                        Masuk
                    </Link>
                    <Link
                        :href="route('register')"
                        class="text-sm font-bold bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-xl transition"
                    >
                        Daftar Gratis
                    </Link>
                </div>
            </div>
        </nav>

        <!-- HERO + LIVE ANIMATED DEMO -->
        <section class="relative bg-[#35419C] pt-14 pb-24 lg:pt-20 lg:pb-32 overflow-hidden rounded-b-[48px] lg:rounded-b-[80px]">
            <div class="max-w-5xl mx-auto px-6 relative z-10 text-center">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white/10 border border-white/20 text-indigo-100 text-xs font-semibold mb-5">
                    <Sparkles class="w-3.5 h-3.5 text-orange-400" />
                    Asisten Inovasi UMKM F&amp;B, Fashion &amp; Kriya
                </span>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white leading-tight mb-5 max-w-3xl mx-auto">
                    Zero Waste, Inovasi Tanpa Batas
                </h1>

                <p class="text-indigo-100/90 text-base lg:text-lg max-w-2xl mx-auto mb-8 leading-relaxed">
                    Ubah bahan baku yang Anda miliki menjadi resep &amp; produk siap jual, hitung HPP secara presisi, hingga ekspor Cetak Biru PDF dalam hitungan detik.
                </p>

                <div class="flex flex-col sm:flex-row justify-center gap-3 mb-12 lg:mb-14">
                    <Link
                        :href="route('register')"
                        class="px-7 py-3.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl transition text-sm"
                    >
                        Mulai Inovasi Gratis
                    </Link>
                    <Link
                        :href="route('login')"
                        class="px-7 py-3.5 bg-white/10 hover:bg-white/20 text-white font-bold rounded-xl border border-white/20 transition text-sm"
                    >
                        Masuk ke Akun
                    </Link>
                </div>

                <!-- Komponen Animasi Mengetik Prompt -> Resep & HPP -->
                <WelcomeDemoPreview />
            </div>
        </section>

        <!-- FITUR UTAMA -->
        <section class="max-w-6xl mx-auto px-6 py-20 lg:py-24">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <h2 class="text-2xl lg:text-3xl font-extrabold text-[#35419C]">Dari Bahan Mentah ke Bisnis Siap Jual</h2>
                <p class="text-slate-500 text-sm lg:text-base mt-2">
                    Satu alur kerja terpadu untuk menekan limbah bahan baku sekaligus memastikan harga jual menguntungkan.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-white rounded-2xl p-6 border border-slate-200 flex flex-col">
                    <div class="w-11 h-11 bg-indigo-50 text-[#35419C] rounded-xl flex items-center justify-center mb-4">
                        <ChefHat class="w-5 h-5" />
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">AI Inovasi Produk</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Masukkan minimal 3 bahan baku, AI langsung meracik ide resep atau produk kreatif lengkap dengan SOP pembuatannya.
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200 flex flex-col">
                    <div class="w-11 h-11 bg-orange-50 text-orange-500 rounded-xl flex items-center justify-center mb-4">
                        <Calculator class="w-5 h-5" />
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Kalkulator HPP Presisi</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Perhitungan modal, scale-up takaran produksi, dan rekomendasi harga jual dieksekusi rumus deterministik bebas salah hitung.
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200 flex flex-col">
                    <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mb-4">
                        <Leaf class="w-5 h-5" />
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Solusi Zero Waste</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Optimalkan stok bahan mendekati kedaluwarsa atau material sisa produksi menjadi produk bernilai jual tinggi.
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200 flex flex-col">
                    <div class="w-11 h-11 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center mb-4">
                        <FileText class="w-5 h-5" />
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Cetak Biru &amp; Strategi</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Dapatkan saran kemasan, copywriting promosi, dan unduh seluruh dokumen SOP beserta HPP ke format PDF A4.
                    </p>
                </div>
            </div>
        </section>

        <!-- PAKET BERLANGGANAN -->
        <section class="max-w-4xl mx-auto px-6 pb-20 lg:pb-28">
            <div class="text-center mb-12">
                <h2 class="text-2xl lg:text-3xl font-extrabold text-[#35419C]">Pilih Paket Inovasi Anda</h2>
                <p class="text-slate-500 text-sm lg:text-base mt-2">Mulai dari gratis, tingkatkan saat bisnis Anda siap bertumbuh.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                <!-- Paket FREE -->
                <div class="bg-white rounded-2xl border border-slate-200 p-8 flex flex-col">
                    <div class="flex items-center gap-2.5 text-[#35419C] mb-1">
                        <CheckCircle2 class="w-7 h-7" />
                        <h3 class="text-2xl font-extrabold">Free</h3>
                    </div>
                    <p class="text-slate-500 text-sm mb-6 pb-6 border-b border-slate-100">Resep dan Inovasi Dasar</p>

                    <ul class="space-y-3.5 mb-8 flex-1 text-sm">
                        <li class="flex items-start text-slate-700 font-medium">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                            Chat Inovasi (Batas 5x / Hari)
                        </li>
                        <li class="flex items-start text-slate-700 font-medium">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-[#35419C] rounded-full shrink-0"></span>
                            Generate Resep &amp; Langkah Dasar
                        </li>
                        <li class="flex items-start text-slate-400">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-slate-300 rounded-full shrink-0"></span>
                            <del>Kalkulasi HPP, Scale-Up &amp; Ekspor PDF</del>
                        </li>
                    </ul>

                    <Link
                        :href="route('register')"
                        class="w-full py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl transition text-center text-sm"
                    >
                        Mulai Gratis
                    </Link>
                </div>

                <!-- Paket PRO -->
                <div class="bg-white rounded-2xl border-2 border-orange-500 p-8 flex flex-col relative overflow-hidden">
                    <div class="flex items-center justify-between mb-1">
                        <div class="flex items-center gap-2.5 text-orange-500">
                            <Crown class="w-7 h-7" />
                            <h3 class="text-2xl font-extrabold">Pro</h3>
                        </div>
                        <span class="text-[11px] font-bold uppercase px-2.5 py-1 rounded-full bg-orange-50 text-orange-600 border border-orange-200">
                            Rekomendasi
                        </span>
                    </div>
                    <p class="text-orange-600/90 text-sm font-medium mb-6 pb-6 border-b border-orange-100">
                        Hitung HPP, Strategi Cuan, Cetak Biru PDF
                    </p>

                    <ul class="space-y-3.5 mb-8 flex-1 text-sm">
                        <li class="flex items-start text-slate-800 font-semibold">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                            Akses Chat Inovasi Tanpa Batas Harian
                        </li>
                        <li class="flex items-start text-slate-800 font-semibold">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                            Kalkulator HPP, Scale-Up &amp; Proyeksi Margin
                        </li>
                        <li class="flex items-start text-slate-800 font-semibold">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                            Cetak Biru Produk (Ekspor PDF A4)
                        </li>
                        <li class="flex items-start text-slate-800 font-semibold">
                            <span class="mr-2.5 mt-1.5 w-1.5 h-1.5 bg-orange-500 rounded-full shrink-0"></span>
                            AI Marketing &amp; Rekomendasi Packaging
                        </li>
                    </ul>

                    <Link
                        :href="route('register')"
                        class="w-full py-3 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl transition text-center text-sm"
                    >
                        Upgrade Pro — Rp {{ formattedProPrice }} / bulan
                    </Link>
                </div>
            </div>
        </section>

        <!-- FORM KONTAK -->
        <section class="bg-white py-20 border-t border-slate-200">
            <div class="max-w-2xl mx-auto px-6">
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-extrabold text-[#35419C]">Hubungi Kami</h2>
                    <p class="text-slate-500 text-sm mt-2">Punya pertanyaan tentang paket langganan atau kebutuhan khusus usaha Anda?</p>
                </div>

                <div
                    v-if="contactSent"
                    class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-3 text-sm font-semibold flex items-center gap-2"
                >
                    <CheckCircle2 class="w-5 h-5 text-emerald-600 shrink-0" />
                    <span>Pesan Anda telah diterima. Tim GuBah akan segera menghubungi Anda.</span>
                </div>

                <form @submit.prevent="submitContact" class="bg-slate-50 rounded-2xl p-6 sm:p-8 border border-slate-200 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                            <input
                                v-model="contactForm.name"
                                type="text"
                                required
                                class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm"
                                placeholder="Nama Anda"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Email</label>
                            <input
                                v-model="contactForm.email"
                                type="email"
                                required
                                class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm"
                                placeholder="nama@usaha.com"
                            >
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Pesan</label>
                        <textarea
                            v-model="contactForm.message"
                            required
                            rows="4"
                            class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm resize-none"
                            placeholder="Tulis pertanyaan atau saran Anda..."
                        ></textarea>
                    </div>
                    <button
                        type="submit"
                        class="w-full py-3.5 bg-[#35419C] hover:bg-[#283280] text-white font-bold rounded-xl transition flex items-center justify-center gap-2 text-sm"
                    >
                        <Send class="w-4 h-4" />
                        <span>Kirim Pesan</span>
                    </button>
                </form>
            </div>
        </section>

        <footer class="bg-slate-900 text-slate-400 py-8 text-center text-xs sm:text-sm">
            <p>&copy; 2026 GuBah — Zero Waste, Inovasi Tanpa Batas. All rights reserved.</p>
        </footer>
    </div>
</template>