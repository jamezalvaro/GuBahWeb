<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Download, Calculator, Info, Lightbulb, Package, Megaphone, Target } from 'lucide-vue-next'; // Tambah icon

const props = defineProps({ recipe: { type: Object, required: true } });

const conversionRates = { 'kg': 1000, 'g': 1, 'liter': 1000, 'ml': 1, 'sdm': 15, 'sdt': 5, 'pcs': 1, 'butir': 1, 'siung': 1 };
const units = Object.keys(conversionRates);

const tableItems = ref(props.recipe.bahan_lengkap.map(bahan => {
    const match = bahan.match(/^([\d.,]+)\s*([a-zA-Z]+)?\s*(.*)/);
    return {
        nama: match ? match[3] : bahan,
        label_asli: bahan,
        req_qty: match ? parseFloat(match[1].replace(',', '.')) : 1,
        req_unit: (match && match[2] && conversionRates[match[2].toLowerCase()]) ? match[2].toLowerCase() : 'g',
        buy_qty: 1, buy_unit: 'kg', buy_price: 0
    };
}));

const porsi = ref(1);
const marginIdeal = 40; 
const isDownloading = ref(false);
const isGeneratingStrategy = ref(false);
const strategyData = ref(null); // Menyimpan hasil strategi AI

const calculatedItems = computed(() => {
    return tableItems.value.map(item => {
        item.buy_price = Math.max(0, Math.abs(item.buy_price || 0));
        item.buy_qty = Math.max(0, Math.abs(item.buy_qty || 1));
        item.req_qty = Math.max(0, Math.abs(item.req_qty || 1));
        const baseReqQty = item.req_qty * conversionRates[item.req_unit];
        const baseBuyQty = item.buy_qty * conversionRates[item.buy_unit];
        const cost = baseBuyQty > 0 ? (item.buy_price / baseBuyQty) * baseReqQty : 0;
        return { ...item, cost: cost };
    });
});

const totalHppResep = computed(() => calculatedItems.value.reduce((sum, item) => sum + item.cost, 0));
const hppPerPorsi = computed(() => porsi.value > 0 ? totalHppResep.value / porsi.value : 0);
const hargaJualSaran = computed(() => hppPerPorsi.value * (1 + (marginIdeal / 100)));

// Request Strategi ke AI
const generateStrategy = async () => {
    isGeneratingStrategy.value = true;
    try {
        const response = await window.axios.post(route('premium.strategy'), {
            nama_resep: props.recipe.nama_resep,
            bahan_baku: props.recipe.bahan_lengkap.join(', ')
        });
        strategyData.value = response.data;
    } catch (error) {
        alert("Gagal merumuskan strategi. Coba lagi.");
    } finally {
        isGeneratingStrategy.value = false;
    }
};

const downloadPdf = async () => {
    isDownloading.value = true;
    try {
        const response = await window.axios.post(route('premium.export_pdf'), {
            nama_resep: props.recipe.nama_resep,
            waktu_total: props.recipe.waktu_total,
            alat_dibutuhkan: props.recipe.alat_dibutuhkan,
            langkah_langkah: props.recipe.langkah_langkah,
            bahan: calculatedItems.value,
            total_hpp: totalHppResep.value,
            hpp_per_porsi: hppPerPorsi.value,
            harga_jual: hargaJualSaran.value,
            margin_persen: marginIdeal,
            strategi: strategyData.value // Mengirim strategi (bisa null)
        }, { responseType: 'blob' });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `Cetak-Biru-${props.recipe.nama_resep.replace(/\s+/g, '-')}.pdf`);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        alert("Gagal mengunduh PDF.");
    } finally {
        isDownloading.value = false;
    }
};

const formatRp = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
</script>

<template>
    <Head title="Analisis Cuan - Premium" />
    
    <!-- Lebar Konsisten dengan Dashboard (max-w-lg) -->
    <div class="h-screen bg-slate-50 flex flex-col max-w-lg mx-auto relative shadow-xl overflow-y-auto">
        
        <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 z-30 shadow-sm flex items-center">
            <Link :href="route('dashboard')" class="p-2 mr-2 text-slate-500 hover:text-[#35419C] bg-slate-100 rounded-full transition">
                <ArrowLeft class="w-5 h-5" />
            </Link>
            <div>
                <h1 class="text-xl font-extrabold text-[#35419C]">Analisis Cuan</h1>
                <p class="text-xs font-semibold text-orange-500 uppercase tracking-wide">Mode Premium</p>
            </div>
        </header>

        <main class="flex-1 p-4 space-y-6 pb-12">
            
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-xl font-bold text-slate-800 text-center">{{ recipe.nama_resep }}</h2>
            </div>

            <!-- Tabel Kalkulator Mobile-Friendly -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-[#35419C] px-5 py-4">
                    <h3 class="text-white font-bold">Harga Pasar Bahan Baku</h3>
                    <p class="text-indigo-200 text-xs mt-0.5">Sistem akan menghitung HPP otomatis tanpa angka minus.</p>
                </div>
                
                <div class="p-4 space-y-5">
                    <div v-for="(item, index) in tableItems" :key="index" class="flex flex-col bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                        
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ item.nama || item.label_asli }}</p>
                        </div>

                        <!-- Grid Input Kebutuhan & Beli -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-[11px] text-slate-500 font-bold uppercase mb-1">Dibutuhkan</p>
                                <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                    <input v-model.number="item.req_qty" type="number" min="0" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                    <select v-model="item.req_unit" class="text-xs py-2 px-1 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                        <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-500 font-bold uppercase mb-1">Kemasan Beli</p>
                                <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                    <input v-model.number="item.buy_qty" type="number" min="0" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                    <select v-model="item.buy_unit" class="text-xs py-2 px-1 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                        <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Perbaikan UI Harga: Rp dipisah pakai garis pembatas -->
                        <div>
                            <p class="text-[11px] text-slate-500 font-bold uppercase mb-1">Harga Beli Kemasan</p>
                            <div class="flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
                                <span class="px-3 py-2 bg-slate-100 text-slate-600 text-sm font-bold border-r border-slate-200">Rp</span>
                                <input v-model.number="item.buy_price" type="number" min="0" placeholder="0" class="w-full border-0 focus:ring-0 text-sm font-bold text-slate-800 px-3">
                            </div>
                        </div>

                        <!-- Hasil Kalkulasi (Tidak numpuk) -->
                        <div class="mt-2 pt-3 border-t border-slate-200 flex justify-between items-center">
                            <p class="text-xs text-slate-500 font-bold">Biaya Proporsional:</p>
                            <p class="text-sm font-extrabold text-[#35419C]">{{ formatRp(calculatedItems[index].cost) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Cuan & Margin -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex flex-col space-y-4">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Modal 1 Resep</p>
                    <p class="text-2xl font-extrabold text-slate-800 break-words">{{ formatRp(totalHppResep) }}</p>
                </div>
                
                <div class="border-t border-slate-100 pt-4">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Jadi Berapa Porsi?</label>
                    <div class="flex items-center space-x-3">
                        <input v-model.number="porsi" type="number" min="1" class="w-24 py-2 px-3 border border-slate-200 rounded-lg focus:ring-[#35419C] text-center font-bold text-base">
                        <span class="text-slate-500 font-medium text-sm">Porsi / Kemasan</span>
                    </div>
                </div>
            </div>

            <div class="bg-[#35419C] p-5 rounded-2xl shadow-lg text-white">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <p class="text-xs font-medium text-indigo-200">Modal Per Porsi</p>
                        <p class="text-lg font-bold break-words">{{ formatRp(hppPerPorsi) }}</p>
                    </div>
                    <div class="bg-orange-500 text-white text-[10px] font-bold px-2 py-1 rounded shadow-sm whitespace-nowrap">
                        Margin {{ marginIdeal }}%
                    </div>
                </div>

                <div class="border-t border-indigo-400/30 pt-4">
                    <p class="text-xs font-medium text-indigo-200">Rekomendasi Harga Jual</p>
                    <p class="text-3xl font-extrabold tracking-tight mt-1 break-words">{{ formatRp(hargaJualSaran) }}</p>
                </div>
            </div>
            <!-- STRATEGI BISNIS AI -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center">
                    <Lightbulb class="w-5 h-5 mr-2 text-orange-500" /> Strategi Bisnis (Premium)
                </h3>
                
                <div v-if="!strategyData" class="flex flex-col items-center justify-center py-6">
                    <p class="text-xs text-slate-500 text-center mb-4">AI belum merumuskan ide packaging dan marketing untuk resep ini.</p>
                    <button @click="generateStrategy" :disabled="isGeneratingStrategy" class="bg-orange-50 hover:bg-orange-100 text-orange-600 border border-orange-200 font-bold py-2.5 px-6 rounded-xl text-sm transition flex items-center">
                        <span v-if="isGeneratingStrategy" class="mr-2 animate-spin border-2 border-orange-500 border-t-transparent rounded-full w-4 h-4"></span>
                        {{ isGeneratingStrategy ? 'AI Sedang Berpikir...' : 'Rumuskan Strategi Sekarang' }}
                    </button>
                </div>
                
                <div v-else class="space-y-4">
                    <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                        <p class="text-xs font-bold text-slate-700 uppercase flex items-center mb-1"><Package class="w-4 h-4 mr-1 text-[#35419C]"/> Ide Packaging</p>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ strategyData.ide_packaging }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                        <p class="text-xs font-bold text-slate-700 uppercase flex items-center mb-1"><Target class="w-4 h-4 mr-1 text-[#35419C]"/> Target Pasar</p>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ strategyData.target_pasar }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                        <p class="text-xs font-bold text-slate-700 uppercase flex items-center mb-1"><Megaphone class="w-4 h-4 mr-1 text-[#35419C]"/> Copywriting Socmed</p>
                        <p class="text-sm text-slate-600 leading-relaxed italic">"{{ strategyData.copywriting_ig }}"</p>
                    </div>
                </div>
            </div>

            <button 
                @click="downloadPdf"
                :disabled="isDownloading"
                class="w-full mt-2 py-4 bg-slate-800 text-white font-bold rounded-2xl hover:bg-slate-900 transition flex items-center justify-center shadow-lg disabled:opacity-50"
            >
                <Download v-if="!isDownloading" class="w-5 h-5 mr-2" />
                <span v-if="isDownloading" class="mr-2 animate-spin border-2 border-white border-t-transparent rounded-full w-5 h-5"></span>
                {{ isDownloading ? 'Menyiapkan PDF...' : 'Download Cetak Biru (PDF)' }}
            </button>
            
        </main>
    </div>
</template>