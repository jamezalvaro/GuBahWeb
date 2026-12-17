<script setup>
import { ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    Calculator,
    Lightbulb,
    Package,
    Megaphone,
    Target,
    Plus,
    Trash2,
    CheckCircle2,
    AlertCircle,
    Layers,
} from 'lucide-vue-next';

const props = defineProps({
    recipe: { type: Object, required: true },
});

const units = ['kg', 'g', 'liter', 'ml', 'sdm', 'sdt', 'pcs', 'butir', 'siung'];

const parseInitialItems = () => {
    const rawList = Array.isArray(props.recipe.bahan_lengkap) ? props.recipe.bahan_lengkap : [];

    return rawList.map((bahan) => {
        const match = String(bahan).match(/^([\d.,]+)\s*([a-zA-Z]+)?\s*(.*)/);
        const rawUnit = match && match[2] ? match[2].toLowerCase() : 'g';

        return {
            nama: match && match[3] ? match[3].trim() : String(bahan),
            label_asli: String(bahan),
            req_qty: match ? parseFloat(match[1].replace(',', '.')) : 1,
            req_unit: units.includes(rawUnit) ? rawUnit : 'g',
            buy_qty: 1,
            buy_unit: 'kg',
            buy_price: '',
        };
    });
};

const tableItems = ref(parseInitialItems());
const yieldPorsi = ref(1);
const targetPorsi = ref(1);
const marginPersen = ref(40);

const isCalculating = ref(false);
const isDownloading = ref(false);
const isGeneratingStrategy = ref(false);
const calculationResult = ref(null);
const isDirty = ref(true);
const formError = ref('');
const strategyData = ref(null);

watch(
    [tableItems, yieldPorsi, targetPorsi, marginPersen],
    () => {
        if (calculationResult.value) {
            isDirty.value = true;
        }
    },
    { deep: true }
);

const addIngredientRow = () => {
    tableItems.value.push({
        nama: '',
        label_asli: '',
        req_qty: 1,
        req_unit: 'g',
        buy_qty: 1,
        buy_unit: 'kg',
        buy_price: '',
    });
};

const removeIngredientRow = (index) => {
    if (tableItems.value.length <= 1) return;
    tableItems.value.splice(index, 1);
};

const validateBeforeCalculate = () => {
    for (const item of tableItems.value) {
        if (!String(item.nama || '').trim()) {
            return 'Semua nama bahan baku wajib diisi.';
        }

        const reqQty = Number(item.req_qty);
        const buyQty = Number(item.buy_qty);
        const buyPrice = Number(item.buy_price);

        if (
            !Number.isFinite(reqQty) || reqQty <= 0 ||
            !Number.isFinite(buyQty) || buyQty <= 0 ||
            !Number.isFinite(buyPrice) || buyPrice <= 0
        ) {
            return 'Harga dan Kuantitas wajib berupa angka lebih dari 0.';
        }
    }

    if (Number(marginPersen.value) < 0 || !Number.isFinite(Number(marginPersen.value))) {
        return 'Persentase margin profit tidak boleh bernilai negatif.';
    }

    return '';
};

const calculateHpp = async () => {
    formError.value = '';
    const clientError = validateBeforeCalculate();

    if (clientError) {
        formError.value = clientError;
        return false;
    }

    isCalculating.value = true;
    try {
        const response = await window.axios.post(route('premium.calculate_hpp'), {
            nama_resep: props.recipe.nama_resep,
            innovation_id: props.recipe.id ?? null,
            yield_porsi: yieldPorsi.value || 1,
            target_porsi: targetPorsi.value || 1,
            margin_persen: marginPersen.value,
            bahan: tableItems.value.map((item) => ({
                nama: String(item.nama).trim(),
                label_asli: item.label_asli || String(item.nama).trim(),
                req_qty: Number(item.req_qty),
                req_unit: item.req_unit,
                buy_qty: Number(item.buy_qty),
                buy_unit: item.buy_unit,
                buy_price: Number(item.buy_price),
            })),
        });

        calculationResult.value = response.data;
        isDirty.value = false;
        return true;
    } catch (error) {
        const errors = error.response?.data?.errors;
        if (errors) {
            const firstKey = Object.keys(errors)[0];
            formError.value = errors[firstKey][0];
        } else {
            formError.value = error.response?.data?.error
                || error.response?.data?.message
                || 'Gagal menghitung HPP. Periksa kembali isian angka Anda.';
        }
        return false;
    } finally {
        isCalculating.value = false;
    }
};

const generateStrategy = async () => {
    if (!calculationResult.value || isDirty.value) {
        const ok = await calculateHpp();
        if (!ok) return;
    }

    isGeneratingStrategy.value = true;
    try {
        const bahanText = tableItems.value
            .map((b) => `${b.req_qty} ${b.req_unit} ${b.nama}`)
            .join(', ');

        const response = await window.axios.post(route('premium.strategy'), {
            nama_resep: props.recipe.nama_resep,
            bahan_baku: bahanText,
            harga_jual: calculationResult.value?.harga_jual ?? null,
        });

        strategyData.value = response.data;
    } catch (error) {
        alert(
            error.response?.data?.error
                || 'Konsultan AI kami sedang sibuk. Silakan tekan tombol Generate kembali dalam beberapa detik.'
        );
    } finally {
        isGeneratingStrategy.value = false;
    }
};

const downloadPdf = async () => {
    if (!calculationResult.value || isDirty.value) {
        const ok = await calculateHpp();
        if (!ok) return;
    }

    isDownloading.value = true;
    try {
        const res = calculationResult.value;
        const response = await window.axios.post(
            route('premium.export_pdf'),
            {
                nama_resep: props.recipe.nama_resep,
                waktu_total: props.recipe.waktu_total,
                alat_dibutuhkan: props.recipe.alat_dibutuhkan,
                langkah_langkah: props.recipe.langkah_langkah,
                bahan: res.bahan,
                yield_porsi: res.yield_porsi,
                target_porsi: res.target_porsi,
                total_hpp: res.total_hpp,
                hpp_per_porsi: res.hpp_per_porsi,
                total_hpp_scale_up: res.total_hpp_scale_up,
                harga_jual: res.harga_jual,
                margin_persen: res.margin_persen,
                strategi: strategyData.value,
            },
            { responseType: 'blob' }
        );

        const url = window.URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `Cetak-Biru-${props.recipe.nama_resep.replace(/\s+/g, '-')}.pdf`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch (error) {
        alert('Gagal membuat PDF. Silakan coba beberapa saat lagi, atau screenshot halaman ini.');
    } finally {
        isDownloading.value = false;
    }
};

const formatRp = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value || 0);
};
</script>

<template>
    <Head title="Kalkulator HPP & Strategi - GuBah Pro" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-900">

        <!-- Header Penuh (Responsif Mobile & Desktop) -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 md:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <Link
                        :href="route('dashboard')"
                        class="p-2 text-slate-600 hover:text-[#35419C] bg-slate-100 hover:bg-slate-200/70 rounded-xl transition shrink-0"
                    >
                        <ArrowLeft class="w-5 h-5" />
                    </Link>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-base md:text-lg font-extrabold text-[#35419C] truncate">Kalkulator HPP & Skala Produksi</h1>
                            <span class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded bg-orange-50 text-orange-600 border border-orange-200">
                                Pro
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 truncate">{{ recipe.nama_resep }}</p>
                    </div>
                </div>

                <div class="hidden md:flex items-center gap-2 shrink-0">
                    <span
                        v-if="calculationResult && !isDirty"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg"
                    >
                        <CheckCircle2 class="w-4 h-4" /> Tersimpan di Database
                    </span>
                    <button
                        @click="downloadPdf"
                        :disabled="isDownloading"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl transition disabled:opacity-50"
                    >
                        <Download class="w-4 h-4" />
                        <span>{{ isDownloading ? 'Menyiapkan PDF...' : 'Unduh Cetak Biru (PDF)' }}</span>
                    </button>
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 md:px-8 py-6 pb-16">

            <!-- Alert Validasi -->
            <div
                v-if="formError"
                class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3.5 rounded-xl flex items-start gap-2.5 text-sm font-medium"
            >
                <AlertCircle class="w-5 h-5 shrink-0 mt-0.5 text-red-500" />
                <span>{{ formError }}</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- KOLOM KIRI (8/12 di Desktop): Bahan Baku + Scale-Up + Strategi -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- KARTU INPUT BAHAN BAKU -->
                    <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="bg-[#35419C] px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h2 class="text-white font-bold text-base">Harga Pasar & Takaran Bahan Baku</h2>
                                <p class="text-indigo-200 text-xs mt-0.5">Masukkan harga beli kemasan dan kuantitas aktual. Perhitungan dieksekusi presisi oleh server.</p>
                            </div>
                            <button
                                type="button"
                                @click="addIngredientRow"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white/15 hover:bg-white/25 text-white text-xs font-bold rounded-xl border border-white/20 transition shrink-0"
                            >
                                <Plus class="w-4 h-4" />
                                <span>Tambah Bahan</span>
                            </button>
                        </div>

                        <!-- TAMPILAN MOBILE: Kartu per Bahan -->
                        <div class="md:hidden p-4 space-y-4">
                            <div
                                v-for="(item, index) in tableItems"
                                :key="index"
                                class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3"
                            >
                                <div class="flex items-center gap-2">
                                    <input
                                        v-model="item.nama"
                                        type="text"
                                        placeholder="Nama bahan baku"
                                        class="flex-1 text-sm font-bold text-slate-800 bg-white border border-slate-200 rounded-lg px-3 py-2 focus:border-[#35419C] focus:ring-[#35419C]"
                                    >
                                    <button
                                        v-if="tableItems.length > 1"
                                        type="button"
                                        @click="removeIngredientRow(index)"
                                        class="p-2 text-slate-400 hover:text-red-600 rounded-lg"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] text-slate-500 font-bold uppercase mb-1">Takaran Resep</label>
                                        <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                            <input v-model="item.req_qty" type="number" step="any" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                            <select v-model="item.req_unit" class="text-xs py-2 px-1.5 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                                <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-slate-500 font-bold uppercase mb-1">Isi Kemasan Beli</label>
                                        <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                            <input v-model="item.buy_qty" type="number" step="any" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                            <select v-model="item.buy_unit" class="text-xs py-2 px-1.5 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                                <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] text-slate-500 font-bold uppercase mb-1">Harga Beli Kemasan</label>
                                    <div class="flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                                        <span class="px-3 py-2 bg-slate-100 text-slate-600 text-sm font-bold border-r border-slate-200">Rp</span>
                                        <input v-model="item.buy_price" type="number" step="any" placeholder="Contoh: 12000" class="w-full border-0 focus:ring-0 text-sm font-bold text-slate-800 px-3">
                                    </div>
                                </div>

                                <div v-if="calculationResult?.bahan?.[index]" class="pt-2.5 border-t border-slate-200 flex justify-between items-center text-xs">
                                    <span class="text-slate-500 font-semibold">Biaya 1 Resep:</span>
                                    <span class="text-sm font-extrabold text-[#35419C]">{{ formatRp(calculationResult.bahan[index].cost) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- TAMPILAN DESKTOP: Tabel Penuh Rapi -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="py-3 px-4">Nama Bahan</th>
                                        <th class="py-3 px-3 w-36">Takaran Resep</th>
                                        <th class="py-3 px-3 w-36">Kemasan Beli</th>
                                        <th class="py-3 px-3 w-44">Harga Beli (Rp)</th>
                                        <th class="py-3 px-3 text-right w-32">Biaya Resep</th>
                                        <th class="py-3 px-3 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <tr v-for="(item, index) in tableItems" :key="index" class="hover:bg-slate-50/60">
                                        <td class="py-3 px-4">
                                            <input
                                                v-model="item.nama"
                                                type="text"
                                                placeholder="Nama bahan"
                                                class="w-full text-sm font-semibold text-slate-800 bg-white border border-slate-200 rounded-lg px-2.5 py-2 focus:border-[#35419C] focus:ring-[#35419C]"
                                            >
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                                <input v-model="item.req_qty" type="number" step="any" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                                <select v-model="item.req_unit" class="text-xs py-2 pl-1.5 pr-5 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                                    <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                                </select>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="flex rounded-lg overflow-hidden border border-slate-200 bg-white">
                                                <input v-model="item.buy_qty" type="number" step="any" class="w-full text-sm py-2 px-2 border-0 focus:ring-0 text-center font-medium">
                                                <select v-model="item.buy_unit" class="text-xs py-2 pl-1.5 pr-5 border-0 border-l border-slate-200 bg-slate-50 focus:ring-0">
                                                    <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                                </select>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                                                <span class="px-2.5 py-2 bg-slate-100 text-slate-500 text-xs font-bold border-r border-slate-200">Rp</span>
                                                <input v-model="item.buy_price" type="number" step="any" placeholder="12000" class="w-full border-0 focus:ring-0 text-sm font-semibold text-slate-800 px-2.5">
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-right font-bold text-[#35419C] whitespace-nowrap">
                                            {{ calculationResult?.bahan?.[index] && !isDirty ? formatRp(calculationResult.bahan[index].cost) : '-' }}
                                        </td>
                                        <td class="py-3 px-3 text-right">
                                            <button
                                                v-if="tableItems.length > 1"
                                                type="button"
                                                @click="removeIngredientRow(index)"
                                                class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                                title="Hapus baris"
                                            >
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- RINCIAN SCALE-UP PRODUKSI (Tampil setelah dihitung server) -->
                    <section v-if="calculationResult" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Layers class="w-5 h-5 text-[#35419C]" />
                                <h3 class="font-bold text-slate-900 text-sm md:text-base">
                                    Rincian Takaran Scale-Up ({{ calculationResult.target_porsi }} Porsi)
                                </h3>
                            </div>
                            <span class="text-xs font-bold text-slate-500">
                                Total Belanja: {{ formatRp(calculationResult.total_hpp_scale_up) }}
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="py-3 px-5">Bahan Baku</th>
                                        <th class="py-3 px-4">Takaran 1 Resep</th>
                                        <th class="py-3 px-4">Takaran {{ calculationResult.target_porsi }} Porsi</th>
                                        <th class="py-3 px-5 text-right">Estimasi Modal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="(row, i) in calculationResult.bahan" :key="i">
                                        <td class="py-3 px-5 font-semibold text-slate-800">{{ row.nama }}</td>
                                        <td class="py-3 px-4 text-slate-600">{{ row.req_qty }} {{ row.req_unit }}</td>
                                        <td class="py-3 px-4 font-bold text-[#35419C]">{{ row.scaled_qty }} {{ row.req_unit }}</td>
                                        <td class="py-3 px-5 text-right font-semibold text-slate-800">{{ formatRp(row.scaled_cost) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- STRATEGI BISNIS AI (UC-07) -->
                    <section class="bg-white p-5 md:p-6 rounded-2xl border border-slate-200">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                                <Lightbulb class="w-5 h-5 text-orange-500" /> Strategi Pemasaran & Packaging
                            </h3>
                            <button
                                v-if="strategyData"
                                @click="generateStrategy"
                                :disabled="isGeneratingStrategy"
                                class="text-xs font-semibold text-[#35419C] hover:underline disabled:opacity-50"
                            >
                                {{ isGeneratingStrategy ? 'Memproses...' : 'Buat Ulang' }}
                            </button>
                        </div>

                        <div v-if="!strategyData" class="flex flex-col items-center justify-center py-6 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                            <p class="text-xs md:text-sm text-slate-500 text-center max-w-md mb-4 px-4">
                                AI akan menyusun ide kemasan, target pembeli, dan caption promosi berdasarkan resep serta harga jual ideal hasil kalkulasi HPP Anda.
                            </p>
                            <button
                                @click="generateStrategy"
                                :disabled="isGeneratingStrategy"
                                class="bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 px-6 rounded-xl text-sm transition flex items-center disabled:opacity-50"
                            >
                                <span v-if="isGeneratingStrategy" class="mr-2 animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4"></span>
                                {{ isGeneratingStrategy ? 'AI Sedang Merumuskan...' : 'Buat Strategi Pemasaran' }}
                            </button>
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-xl">
                                <p class="text-xs font-bold text-[#35419C] uppercase flex items-center gap-1.5 mb-2">
                                    <Package class="w-4 h-4" /> Ide Packaging
                                </p>
                                <p class="text-sm text-slate-700 leading-relaxed">{{ strategyData.ide_packaging }}</p>
                            </div>
                            <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-xl">
                                <p class="text-xs font-bold text-[#35419C] uppercase flex items-center gap-1.5 mb-2">
                                    <Target class="w-4 h-4" /> Target Pasar
                                </p>
                                <p class="text-sm text-slate-700 leading-relaxed">{{ strategyData.target_pasar }}</p>
                            </div>
                            <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-xl">
                                <p class="text-xs font-bold text-[#35419C] uppercase flex items-center gap-1.5 mb-2">
                                    <Megaphone class="w-4 h-4" /> Copywriting Promosi
                                </p>
                                <p class="text-sm text-slate-700 leading-relaxed italic">"{{ strategyData.copywriting_ig }}"</p>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- KOLOM KANAN (4/12 di Desktop, Sticky): Parameter & Ringkasan HPP -->
                <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">

                    <!-- Parameter Porsi, Skala & Margin -->
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 space-y-4">
                        <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">Parameter Produksi</h3>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">1 Resep Jadi Berapa Porsi?</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model.number="yieldPorsi"
                                    type="number"
                                    min="1"
                                    class="w-24 py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-center font-bold text-sm focus:border-[#35419C] focus:ring-[#35419C]"
                                >
                                <span class="text-xs text-slate-500 font-medium">Porsi / Resep</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Target Skala Produksi (Scale-Up)</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model.number="targetPorsi"
                                    type="number"
                                    min="1"
                                    placeholder="1"
                                    class="w-24 py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-center font-bold text-sm focus:border-[#35419C] focus:ring-[#35419C]"
                                >
                                <span class="text-xs text-slate-500 font-medium">Porsi (mis. 50 porsi/hari)</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Target Margin Profit (%)</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model.number="marginPersen"
                                    type="number"
                                    min="0"
                                    step="1"
                                    class="w-24 py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-center font-bold text-sm focus:border-[#35419C] focus:ring-[#35419C]"
                                >
                                <span class="text-xs text-slate-500 font-medium">% dari HPP</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="calculateHpp"
                            :disabled="isCalculating"
                            class="w-full py-3 bg-[#35419C] hover:bg-[#283280] text-white font-bold text-sm rounded-xl transition flex items-center justify-center gap-2 disabled:opacity-50"
                        >
                            <span v-if="isCalculating" class="animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4"></span>
                            <Calculator v-else class="w-4 h-4" />
                            <span>{{ isCalculating ? 'Menghitung...' : 'Kalkulasi HPP Sekarang' }}</span>
                        </button>
                    </div>

                    <!-- Hasil Ringkasan Finansial -->
                    <div class="bg-[#35419C] p-6 rounded-2xl text-white space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-indigo-200">Proyeksi Finansial</span>
                            <span class="bg-orange-500 text-white text-[11px] font-bold px-2.5 py-0.5 rounded">
                                Margin {{ calculationResult ? calculationResult.margin_persen : marginPersen }}%
                            </span>
                        </div>

                        <template v-if="calculationResult">
                            <div class="grid grid-cols-2 gap-3 pt-1">
                                <div class="bg-white/10 rounded-xl p-3">
                                    <p class="text-[11px] text-indigo-200">Modal 1 Resep</p>
                                    <p class="text-sm font-bold mt-0.5">{{ formatRp(calculationResult.total_hpp) }}</p>
                                </div>
                                <div class="bg-white/10 rounded-xl p-3">
                                    <p class="text-[11px] text-indigo-200">Modal / Porsi</p>
                                    <p class="text-sm font-bold mt-0.5">{{ formatRp(calculationResult.hpp_per_porsi) }}</p>
                                </div>
                            </div>

                            <div class="border-t border-indigo-400/30 pt-4">
                                <p class="text-xs text-indigo-200">Rekomendasi Harga Jual / Porsi</p>
                                <p class="text-3xl font-extrabold tracking-tight mt-1">{{ formatRp(calculationResult.harga_jual) }}</p>
                                <p class="text-xs text-emerald-300 font-semibold mt-1">
                                    Estimasi laba: {{ formatRp(calculationResult.profit_per_porsi) }} / porsi
                                </p>
                            </div>

                            <div class="border-t border-indigo-400/30 pt-3 flex justify-between text-xs">
                                <span class="text-indigo-200">Total Laba ({{ calculationResult.target_porsi }} porsi)</span>
                                <span class="font-bold text-white">{{ formatRp(calculationResult.total_profit_scale_up) }}</span>
                            </div>

                            <p v-if="isDirty" class="text-[11px] text-amber-200 bg-amber-500/20 border border-amber-300/30 rounded-lg px-3 py-2">
                                Ada perubahan input. Klik <strong>Kalkulasi HPP Sekarang</strong> untuk memperbarui angka.
                            </p>
                        </template>

                        <div v-else class="py-4 text-center text-xs text-indigo-200 leading-relaxed">
                            Isi harga beli kemasan pada daftar bahan lalu klik <strong>Kalkulasi HPP Sekarang</strong> untuk melihat hasil presisi dari server.
                        </div>
                    </div>

                    <!-- Tombol Download PDF (Mobile & Sidebar Desktop) -->
                    <button
                        @click="downloadPdf"
                        :disabled="isDownloading"
                        class="w-full py-3.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm rounded-2xl transition flex items-center justify-center gap-2 disabled:opacity-50"
                    >
                        <span v-if="isDownloading" class="animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4"></span>
                        <Download v-else class="w-4 h-4" />
                        <span>{{ isDownloading ? 'Menyiapkan PDF...' : 'Download Cetak Biru (PDF)' }}</span>
                    </button>

                </aside>
            </div>
        </main>
    </div>
</template>