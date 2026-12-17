<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import {
    Sparkles,
    Send,
    Clock,
    Calculator,
    Package,
    FileText,
    ChefHat,
    Croissant,
    Scissors,
} from 'lucide-vue-next';

const scenarios = [
    {
        id: 'fnb',
        label: 'Kuliner F&B',
        icon: ChefHat,
        prompt: 'Pisang kematangan, cokelat bubuk, kulit lumpia',
        title: 'Lumpia Pisang Cokelat Lumer',
        tag: 'Zero Waste',
        time: '25 Menit',
        ingredients: ['3 buah pisang matang', '30g cokelat bubuk', '10 lembar kulit lumpia'],
        steps: [
            'Lumatkan pisang matang lalu aduk rata bersama cokelat bubuk.',
            'Isi adonan ke kulit lumpia, gulung rapat, lalu goreng hingga keemasan.',
        ],
        hpp: {
            modal: 'Rp 3.200',
            margin: '50%',
            hargaJual: 'Rp 4.800',
            unit: '/ porsi',
        },
        packaging: 'Paper box kraft anti-minyak + stiker segel brand',
    },
    {
        id: 'bakery',
        label: 'Bakery & Snack',
        icon: Croissant,
        prompt: 'Tepung terigu, matcha, mentega',
        title: 'Matcha Butter Cookies Renyah',
        tag: 'Siap Jual',
        time: '35 Menit',
        ingredients: ['250g tepung terigu', '15g bubuk matcha', '120g mentega'],
        steps: [
            'Kocok mentega lembut lalu masukkan ayakan terigu dan bubuk matcha.',
            'Cetak adonan tipis dan panggang suhu 160°C selama 18 menit.',
        ],
        hpp: {
            modal: 'Rp 18.500',
            margin: '45%',
            hargaJual: 'Rp 26.800',
            unit: '/ toples',
        },
        packaging: 'Toples silinder bening 300ml dengan pita hijau sage',
    },
    {
        id: 'kriya',
        label: 'Fashion & Kriya',
        icon: Scissors,
        prompt: 'Kain perca denim, kancing kayu, tali katun',
        title: 'Tote Bag Patchwork Denim',
        tag: 'Upcycle',
        time: '60 Menit',
        ingredients: ['300g kain perca denim', '4 pcs kancing kayu', '1,5m tali katun'],
        steps: [
            'Susun pola patchwork dari potongan denim lalu jahit menjadi badan tas.',
            'Pasang tali katun sebagai pegangan dan kancing kayu sebagai penutup.',
        ],
        hpp: {
            modal: 'Rp 22.000',
            margin: '60%',
            hargaJual: 'Rp 35.200',
            unit: '/ pcs',
        },
        packaging: 'Hangtag kertas daur ulang + pouch kain serut',
    },
];

const activeIndex = ref(0);
const typedText = ref('');
const phase = ref('typing');
const showProStrip = ref(false);
const isPaused = ref(false);

const activeScenario = computed(() => scenarios[activeIndex.value]);

const timers = new Set();

const schedule = (fn, delay) => {
    const id = setTimeout(() => {
        timers.delete(id);
        fn();
    }, delay);
    timers.add(id);
};

const clearAllTimers = () => {
    timers.forEach((id) => clearTimeout(id));
    timers.clear();
};

const runScenario = (index) => {
    clearAllTimers();
    activeIndex.value = index;
    typedText.value = '';
    phase.value = 'typing';
    showProStrip.value = false;

    const fullText = scenarios[index].prompt;
    let charPos = 0;

    const typeNext = () => {
        if (charPos < fullText.length) {
            typedText.value += fullText.charAt(charPos);
            charPos += 1;
            schedule(typeNext, 38);
        } else {
            schedule(() => {
                phase.value = 'loading';
                schedule(() => {
                    phase.value = 'result';
                    schedule(() => {
                        showProStrip.value = true;
                    }, 350);

                    schedule(() => {
                        if (!isPaused.value) {
                            runScenario((index + 1) % scenarios.length);
                        }
                    }, 5200);
                }, 950);
            }, 350);
        }
    };

    schedule(typeNext, 250);
};

const selectScenario = (index) => {
    isPaused.value = false;
    runScenario(index);
};

onMounted(() => {
    runScenario(0);
});

onUnmounted(() => {
    clearAllTimers();
});
</script>

<template>
    <div
        class="w-full max-w-2xl mx-auto text-left"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
    >
        <!-- Tab Pilihan Sektor Demo -->
        <div class="flex flex-wrap items-center justify-center gap-2 mb-4">
            <button
                v-for="(item, idx) in scenarios"
                :key="item.id"
                type="button"
                @click="selectScenario(idx)"
                :class="[
                    'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition border',
                    activeIndex === idx
                        ? 'bg-white text-[#35419C] border-white shadow-sm'
                        : 'bg-white/10 text-indigo-100 border-white/20 hover:bg-white/20',
                ]"
            >
                <component :is="item.icon" class="w-3.5 h-3.5" />
                <span>{{ item.label }}</span>
            </button>
        </div>

        <!-- Bingkai Simulasi Aplikasi GuBah -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-lg overflow-hidden">
            <!-- Top Bar Mini -->
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                </div>
                <span class="text-[11px] font-bold text-[#35419C] inline-flex items-center gap-1">
                    <Sparkles class="w-3 h-3 text-orange-500" />
                    Simulasi Ruang Inovasi GuBah
                </span>
                <span class="text-[10px] font-semibold text-slate-400">Live Preview</span>
            </div>

            <!-- Area Prompt Input -->
            <div class="p-4 sm:p-5 bg-slate-50/60 border-b border-slate-100">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                    Input Bahan Baku (Min. 3 Bahan)
                </p>
                <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-xs">
                    <div class="flex-1 text-sm font-medium text-slate-800 min-h-[20px] flex items-center">
                        <span>{{ typedText }}</span>
                        <span
                            v-if="phase === 'typing'"
                            class="inline-block w-0.5 h-4 bg-[#35419C] ml-0.5 animate-pulse"
                        ></span>
                    </div>
                    <div
                        :class="[
                            'p-2 rounded-lg transition shrink-0',
                            phase === 'loading'
                                ? 'bg-orange-500 text-white scale-95'
                                : 'bg-[#35419C] text-white',
                        ]"
                    >
                        <Send class="w-3.5 h-3.5" />
                    </div>
                </div>
            </div>

            <!-- Area Hasil Dinamis (Fixed Min-Height agar Halaman Tidak Loncat) -->
            <div class="p-4 sm:p-5 min-h-[300px] sm:min-h-[285px] flex flex-col justify-center">
                <!-- State: Mengetik -->
                <div v-if="phase === 'typing'" class="text-center py-10 space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-[#35419C] flex items-center justify-center mx-auto">
                        <Sparkles class="w-5 h-5" />
                    </div>
                    <p class="text-sm font-bold text-slate-700">Mari berinovasi!</p>
                    <p class="text-xs text-slate-400">Mengetik daftar bahan baku ke asisten GuBah...</p>
                </div>

                <!-- State: Loading AI -->
                <div v-else-if="phase === 'loading'" class="py-10 flex flex-col items-center justify-center gap-3">
                    <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-50 border border-indigo-100 text-[#35419C]">
                        <div class="flex gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#35419C] animate-bounce" style="animation-delay: 0ms"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-[#35419C] animate-bounce" style="animation-delay: 150ms"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-[#35419C] animate-bounce" style="animation-delay: 300ms"></span>
                        </div>
                        <span class="text-xs font-semibold">Meracik resep &amp; menghitung estimasi HPP...</span>
                    </div>
                </div>

                <!-- State: Hasil Resep + HPP + Strategi -->
                <Transition
                    enter-active-class="transition duration-400 ease-out"
                    enter-from-class="opacity-0 translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="phase === 'result'" class="space-y-4">
                        <!-- Header Resep -->
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 mb-1">
                                    {{ activeScenario.tag }}
                                </span>
                                <h3 class="text-base font-extrabold text-[#35419C]">
                                    {{ activeScenario.title }}
                                </h3>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-lg border border-orange-100">
                                <Clock class="w-3.5 h-3.5" />
                                {{ activeScenario.time }}
                            </span>
                        </div>

                        <!-- Bahan & Langkah Ringkas -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="font-bold text-slate-700 uppercase tracking-wide text-[10px] mb-1.5">Bahan Utama</p>
                                <ul class="space-y-1 text-slate-600 list-disc list-inside">
                                    <li v-for="b in activeScenario.ingredients" :key="b">{{ b }}</li>
                                </ul>
                            </div>
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="font-bold text-slate-700 uppercase tracking-wide text-[10px] mb-1.5">Langkah Singkat</p>
                                <ol class="space-y-1 text-slate-600 list-decimal list-inside">
                                    <li v-for="s in activeScenario.steps" :key="s">{{ s }}</li>
                                </ol>
                            </div>
                        </div>

                        <!-- Strip Fitur Pro (HPP + Packaging + PDF) -->
                        <Transition
                            enter-active-class="transition duration-300 ease-out"
                            enter-from-class="opacity-0 translate-y-2"
                            enter-to-class="opacity-100 translate-y-0"
                        >
                            <div
                                v-if="showProStrip"
                                class="rounded-xl bg-[#35419C] text-white p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center"
                            >
                                <div class="sm:col-span-5 flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                                        <Calculator class="w-4 h-4 text-orange-300" />
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-indigo-200 font-semibold uppercase">
                                            HPP {{ activeScenario.hpp.modal }} · Margin {{ activeScenario.hpp.margin }}
                                        </p>
                                        <p class="text-sm font-extrabold">
                                            Jual {{ activeScenario.hpp.hargaJual }}
                                            <span class="text-[11px] font-medium text-indigo-200">{{ activeScenario.hpp.unit }}</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="sm:col-span-5 flex items-start gap-2 sm:border-l sm:border-white/15 sm:pl-3">
                                    <Package class="w-4 h-4 text-orange-300 shrink-0 mt-0.5" />
                                    <p class="text-[11px] text-indigo-100 leading-snug">
                                        {{ activeScenario.packaging }}
                                    </p>
                                </div>

                                <div class="sm:col-span-2 flex sm:justify-end">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-500 text-white text-[10px] font-bold">
                                        <FileText class="w-3 h-3" /> PDF
                                    </span>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>