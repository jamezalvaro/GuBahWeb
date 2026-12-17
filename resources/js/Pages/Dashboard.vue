<script setup>
import { ref, computed, nextTick, watch, onMounted } from 'vue';
import { Head, usePage, Link } from '@inertiajs/vue3';
import {
    Send,
    Menu,
    Search,
    MessageSquarePlus,
    Settings,
    X,
    Crown,
    Siren,
    Shield,
    Sparkles,
    AlertCircle,
    CheckCircle2,
    XCircle,
    Info,
    Calculator,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
const rawHistory = ref(page.props.chatHistory || []);

const showSidebar = ref(false);
const showSearch = ref(false);
const searchQuery = ref('');
const showProfileModal = ref(false);
const showProModal = ref(false);
const proModalConfig = ref({ title: '', desc: '' });
const showOnboardingTip = ref(true);

const messages = ref([]);
const inputIngredients = ref('');
const inputError = ref('');
const isLoadingAI = ref(false);
const isLoadingHook = ref(false);
const chatContainer = ref(null);
const ingredientInput = ref(null);
const loadingText = ref('');

const loadingPhrases = [
    'Sedang mencampur bahan...',
    'Memilih racikan terbaik...',
    'Merumuskan ide inovasi...',
];

const quickSamples = [
    'Ayam, bawang putih, tepung maizena',
    'Tepung terigu, matcha, mentega',
    'Pisang, cokelat bubuk, kulit lumpia',
];

const isChatEmpty = computed(() => messages.value.length === 0 && !isLoadingAI.value);

const firstName = computed(() => {
    const fullName = user.value?.name || '';
    return fullName.split(' ')[0] || 'Inovator';
});

const notification = ref({ show: false, type: '', message: '' });
let notifTimer = null;

const showNotification = (type, message) => {
    if (!message) return;
    clearTimeout(notifTimer);
    notification.value = { show: true, type, message };
    notifTimer = setTimeout(() => {
        notification.value.show = false;
    }, 3500);
};

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) showNotification('success', flash.success);
        else if (flash?.error) showNotification('error', flash.error);
    },
    { deep: true, immediate: true }
);

onMounted(() => {
    if (localStorage.getItem('gubah_onboarding_dismissed') === '1') {
        showOnboardingTip.value = false;
    }
    ingredientInput.value?.focus();
});

const dismissOnboardingTip = () => {
    showOnboardingTip.value = false;
    localStorage.setItem('gubah_onboarding_dismissed', '1');
};

const filteredHistory = computed(() => {
    if (!searchQuery.value) return rawHistory.value;
    const q = searchQuery.value.toLowerCase();
    return rawHistory.value.filter((item) => {
        const bahan = (item.ingredients || '').toLowerCase();
        const namaResep = item.ai_response?.nama_resep?.toLowerCase() || '';
        return bahan.includes(q) || namaResep.includes(q);
    });
});

const scrollToBottom = async () => {
    await nextTick();
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};

const loadHistoryChat = (historyItem) => {
    inputError.value = '';
    messages.value = [
        { role: 'user', content: historyItem.ingredients },
        { role: 'ai', content: historyItem.ai_response, type: 'recipe' },
    ];
    if (window.innerWidth < 768) showSidebar.value = false;
    scrollToBottom();
};

const startNewChat = async () => {
    messages.value = [];
    inputIngredients.value = '';
    inputError.value = '';
    showSidebar.value = false;
    await nextTick();
    ingredientInput.value?.focus();
};

const applySample = (sampleText) => {
    inputIngredients.value = sampleText;
    inputError.value = '';
    ingredientInput.value?.focus();
};

const sendIngredients = async () => {
    if (isLoadingAI.value) return;

    const payload = inputIngredients.value.trim();
    if (!payload) return;

    const items = payload
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item.length > 0);

    if (items.length < 3) {
        inputError.value = 'Mohon masukkan minimal 3 bahan baku yang dipisahkan dengan tanda koma (,).';
        return;
    }

    inputError.value = '';
    messages.value = [{ role: 'user', content: payload }];
    inputIngredients.value = '';
    isLoadingAI.value = true;
    loadingText.value = loadingPhrases[Math.floor(Math.random() * loadingPhrases.length)];
    scrollToBottom();

    try {
        const response = await window.axios.post(route('ideation.generate'), { ingredients: payload });
        const aiData = response.data;

        messages.value.push({ role: 'ai', content: aiData, type: 'recipe' });

        rawHistory.value.unshift({
            ingredients: payload,
            ai_response: aiData,
            created_at: new Date().toISOString(),
        });
    } catch (error) {
        if (error.response?.data?.is_pro_trigger) {
            triggerPaywallHook('injection');
        } else {
            const msg = error.response?.data?.error
                || error.response?.data?.message
                || 'Mesin ide kami sedang beristirahat. Silakan coba klik Generate sekali lagi dalam beberapa detik.';
            messages.value.push({ role: 'ai', content: msg, type: 'error' });
        }
    } finally {
        isLoadingAI.value = false;
        scrollToBottom();
    }
};

const triggerPaywallHook = (hookType) => {
    if (isLoadingHook.value) return;
    isLoadingHook.value = true;
    setTimeout(() => {
        isLoadingHook.value = false;
        if (hookType === 'packaging') {
            proModalConfig.value = {
                title: 'Jangan salah pilih Packaging!',
                desc: 'Rekomendasi kemasan dan copywriting promosi tersedia khusus di GuBah Pro.',
            };
        } else if (hookType === 'hpp') {
            proModalConfig.value = {
                title: 'Hitung HPP & Skala Produksi Presisi!',
                desc: 'Buka kalkulator HPP deterministik, proyeksi margin, dan ekspor Cetak Biru PDF di GuBah Pro.',
            };
        } else {
            proModalConfig.value = {
                title: 'Akses Fitur GuBah Pro',
                desc: 'Permintaan tersebut termasuk fitur bisnis lanjutan. Upgrade akun untuk membuka akses penuh.',
            };
        }
        showProModal.value = true;
    }, 450);
};
</script>

<template>
    <Head title="GuBah - Dashboard" />

    <div class="h-screen bg-slate-50 flex w-full relative overflow-hidden font-sans text-slate-900">

        <!-- Backdrop Mobile -->
        <div
            v-if="showSidebar"
            class="md:hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40"
            @click="showSidebar = false"
        ></div>

        <!-- SIDEBAR KIRI (Default Tertutup di Mobile & Desktop) -->
        <aside
            :class="[
                'fixed md:relative inset-y-0 left-0 z-50 w-[280px] bg-white h-full flex flex-col border-r border-slate-200 transition-all duration-300 ease-in-out shrink-0',
                showSidebar ? 'translate-x-0 md:ml-0' : '-translate-x-full md:-ml-[280px]',
            ]"
        >
            <div class="p-4 border-b border-slate-200 flex items-center justify-between h-16">
                <img src="/images/Logo with Text.png" alt="GuBah" class="h-6 object-contain">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="showSearch = !showSearch"
                        class="text-slate-500 hover:text-[#35419C] transition p-1.5 bg-slate-100 rounded-lg"
                        title="Cari riwayat"
                    >
                        <Search class="w-4 h-4" />
                    </button>
                    <button
                        type="button"
                        @click="showSidebar = false"
                        class="text-slate-500 hover:text-slate-800 p-1.5 bg-slate-100 rounded-lg transition"
                        title="Tutup sidebar"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <div v-if="showSearch" class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari resep atau bahan..."
                    class="w-full text-sm py-2 px-3 bg-white border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C]"
                >
            </div>

            <div class="p-4">
                <button
                    type="button"
                    @click="startNewChat"
                    class="w-full bg-[#35419C] hover:bg-[#283280] text-white font-semibold text-sm py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-2"
                >
                    <MessageSquarePlus class="w-4 h-4" />
                    <span>Inovasi Baru</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-4 pb-4 space-y-2 custom-scrollbar">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Riwayat Inovasi</p>
                <div v-if="filteredHistory.length === 0" class="text-center text-xs text-slate-400 py-6">
                    Belum ada riwayat inovasi.
                </div>
                <button
                    v-for="item in filteredHistory"
                    :key="item.id || item.created_at"
                    type="button"
                    @click="loadHistoryChat(item)"
                    class="w-full text-left p-3 bg-slate-50/80 hover:bg-indigo-50/50 border border-slate-200/80 hover:border-[#35419C]/40 rounded-xl transition group"
                >
                    <p class="text-sm font-bold text-slate-800 truncate group-hover:text-[#35419C]">
                        {{ item.ai_response?.nama_resep || 'Resep Terputus' }}
                    </p>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5">
                        <span class="font-semibold text-slate-400">Bahan:</span> {{ item.ingredients }}
                    </p>
                </button>
            </div>

            <div class="p-4 border-t border-slate-200 space-y-2.5 bg-white">
                <Link
                    v-if="user.role === 'admin'"
                    :href="route('admin.dashboard')"
                    class="w-full py-2.5 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold rounded-xl border border-red-200 flex items-center justify-center gap-2 transition"
                >
                    <Shield class="w-4 h-4" /> Panel Superadmin
                </Link>

                <Link
                    v-if="user.role === 'free'"
                    :href="route('upgrade')"
                    class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 rounded-xl flex items-center justify-center gap-2 transition text-xs"
                >
                    <Crown class="w-4 h-4" /> Upgrade ke GuBah Pro
                </Link>

                <div class="flex items-center justify-between pt-1">
                    <div class="flex items-center gap-2.5 overflow-hidden">
                        <div class="w-8 h-8 bg-[#35419C] text-white rounded-full flex justify-center items-center font-bold text-xs shrink-0 overflow-hidden">
                            <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                            <span v-else>{{ user.name.charAt(0) }}</span>
                        </div>
                        <div class="truncate">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ user.name }}</p>
                            <p class="text-[10px] font-semibold text-orange-500 uppercase">{{ user.role }}</p>
                        </div>
                    </div>
                    <Link :href="route('settings')" class="p-2 text-slate-400 hover:text-[#35419C] rounded-lg transition">
                        <Settings class="w-4 h-4" />
                    </Link>
                </div>
            </div>
        </aside>

        <!-- AREA KANAN -->
        <div class="flex-1 flex flex-col min-w-0 h-screen relative bg-slate-50">

            <header class="bg-white border-b border-slate-200 px-4 md:px-6 h-16 sticky top-0 z-30 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="showSidebar = !showSidebar"
                        class="p-2 text-slate-500 hover:text-[#35419C] hover:bg-slate-100 rounded-xl transition"
                        title="Menu & Riwayat"
                    >
                        <Menu class="w-5 h-5" />
                    </button>
                    <div>
                        <h1 class="text-lg font-extrabold text-[#35419C] leading-none">GuBah</h1>
                        <p class="text-[10px] font-bold text-orange-500 uppercase tracking-widest mt-0.5">{{ user.role }} ACCOUNT</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        v-if="!isChatEmpty"
                        type="button"
                        @click="startNewChat"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-[#35419C] bg-slate-100 hover:bg-indigo-50 rounded-lg transition"
                    >
                        <MessageSquarePlus class="w-3.5 h-3.5" />
                        <span>Chat Baru</span>
                    </button>
                    <button
                        type="button"
                        @click="showProfileModal = true"
                        class="w-9 h-9 bg-[#35419C] rounded-full flex items-center justify-center text-white font-bold overflow-hidden border border-slate-200"
                    >
                        <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                        <span v-else>{{ user.name.charAt(0) }}</span>
                    </button>
                </div>
            </header>

            <!-- WORKSPACE: Menggunakan Flex Spacer Dinamis agar Input Berpindah Halus Tengah <-> Bawah -->
            <div class="flex-1 flex flex-col min-h-0 relative overflow-hidden">

                <!-- AREA ATAS: Spacer (saat kosong) atau Daftar Pesan Scrollable (saat chat aktif) -->
                <main
                    ref="chatContainer"
                    :class="[
                        'flex-1 min-h-0 transition-all duration-300',
                        isChatEmpty ? 'overflow-hidden' : 'overflow-y-auto px-4 pt-6 pb-4 custom-scrollbar',
                    ]"
                >
                    <div v-if="!isChatEmpty" class="max-w-3xl mx-auto w-full space-y-6">
                        <div
                            v-for="(msg, idx) in messages"
                            :key="idx"
                            :class="['flex', msg.role === 'user' ? 'justify-end' : 'justify-start']"
                        >
                            <!-- BUBBLE USER -->
                            <div
                                v-if="msg.role === 'user'"
                                class="bg-[#35419C] text-white px-5 py-3.5 rounded-2xl rounded-br-sm max-w-[85%] md:max-w-[75%]"
                            >
                                <p class="text-sm font-medium leading-relaxed">{{ msg.content }}</p>
                            </div>

                            <!-- BUBBLE AI -->
                            <div v-else-if="msg.role === 'ai'" class="flex flex-col items-start w-full">
                                <div
                                    v-if="msg.type === 'error'"
                                    class="bg-red-50 text-red-700 px-4 py-3 rounded-2xl text-sm font-medium border border-red-200 flex items-start gap-2"
                                >
                                    <AlertCircle class="w-4 h-4 shrink-0 mt-0.5 text-red-500" />
                                    <span>{{ msg.content }}</span>
                                </div>

                                <div v-else class="text-slate-800 text-sm w-full bg-white p-5 md:p-6 rounded-2xl border border-slate-200">
                                    <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                                        <h3 class="font-extrabold text-base md:text-lg text-[#35419C]">
                                            {{ msg.content.nama_resep }}
                                        </h3>
                                        <span class="text-xs font-semibold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-lg border border-orange-100">
                                            Estimasi: {{ msg.content.waktu_total }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                                            <p class="font-bold text-[#35419C] text-xs uppercase tracking-wide mb-2">Bahan Lengkap</p>
                                            <ul class="list-disc list-inside text-slate-700 space-y-1">
                                                <li v-for="bahan in msg.content.bahan_lengkap" :key="bahan">{{ bahan }}</li>
                                            </ul>
                                        </div>

                                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                                            <p class="font-bold text-[#35419C] text-xs uppercase tracking-wide mb-2">Alat Dibutuhkan</p>
                                            <ul class="list-disc list-inside text-slate-700 space-y-1">
                                                <li v-for="alat in msg.content.alat_dibutuhkan" :key="alat">{{ alat }}</li>
                                            </ul>
                                        </div>
                                    </div>

                                    <p class="font-bold text-[#35419C] text-xs uppercase tracking-wide mb-2">Langkah Pembuatan</p>
                                    <ol class="list-decimal list-inside mb-6 pl-1 text-slate-700 space-y-2 leading-relaxed">
                                        <li v-for="langkah in msg.content.langkah_langkah" :key="langkah">{{ langkah }}</li>
                                    </ol>

                                    <div v-if="idx === messages.length - 1" class="pt-4 border-t border-slate-100">
                                        <div v-if="user.role === 'free'" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <button
                                                type="button"
                                                @click="triggerPaywallHook('packaging')"
                                                :disabled="isLoadingHook"
                                                class="bg-[#35419C] hover:bg-[#283280] text-white text-xs md:text-sm font-semibold py-3 px-5 rounded-xl transition disabled:opacity-60"
                                            >
                                                Strategi Packagingnya gimana?
                                            </button>
                                            <button
                                                type="button"
                                                @click="triggerPaywallHook('hpp')"
                                                :disabled="isLoadingHook"
                                                class="bg-orange-500 hover:bg-orange-600 text-white text-xs md:text-sm font-semibold py-3 px-5 rounded-xl transition disabled:opacity-60"
                                            >
                                                Hitung HPP & Skala 100 Porsi
                                            </button>
                                        </div>
                                        <div v-else class="flex justify-start">
                                            <Link
                                                :href="route('premium.kalkulator')"
                                                method="post"
                                                :data="{ recipe: msg.content }"
                                                as="button"
                                                class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-6 py-3 rounded-xl transition inline-flex items-center justify-center gap-2 w-full sm:w-auto"
                                            >
                                                <Calculator class="w-4 h-4" />
                                                <span>Analisis Cuan (HPP, Skala & Strategi)</span>
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- LOADING INDICATOR -->
                        <div v-if="isLoadingAI" class="flex justify-start">
                            <div class="flex items-center gap-2.5 px-4 py-3 text-[#35419C] bg-white rounded-2xl border border-indigo-100">
                                <div class="flex space-x-1 items-center">
                                    <span class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0s"></span>
                                    <span class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0.15s"></span>
                                    <span class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0.3s"></span>
                                </div>
                                <span class="text-sm font-medium">{{ loadingText }}</span>
                            </div>
                        </div>
                    </div>
                </main>

                <!-- AREA FORM INPUT (Satu Elemen: Mengambang di Tengah saat Kosong, Turun ke Bawah saat Loading/Aktif) -->
                <div
                    :class="[
                        'shrink-0 w-full px-4 transition-all duration-300 z-20',
                        isChatEmpty
                            ? 'py-4'
                            : 'py-4 bg-slate-50/95 backdrop-blur border-t border-slate-200/80',
                    ]"
                >
                    <div class="max-w-3xl mx-auto w-full">

                        <!-- Sapaan Pembuka (Hanya tampil saat form di tengah layar) -->
                        <div v-if="isChatEmpty" class="text-center mb-6 space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 text-[#35419C] text-xs font-bold border border-indigo-100 mb-1">
                                <Sparkles class="w-3.5 h-3.5 text-orange-500" />
                                <span>Halo, {{ firstName }}</span>
                            </div>
                            <h2 class="text-2xl sm:text-4xl font-extrabold text-[#35419C] tracking-tight">
                                Mari berinovasi!
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                                Masukkan minimal 3 bahan baku yang Anda miliki, dan GuBah akan meracik ide produk serta resep siap jual.
                            </p>
                        </div>

                        <!-- Kotak Input Utama -->
                        <form
                            @submit.prevent="sendIngredients"
                            :class="[
                                'relative bg-white rounded-2xl border transition flex items-center p-1.5',
                                inputError
                                    ? 'border-red-300 ring-2 ring-red-100'
                                    : 'border-slate-200 focus-within:border-[#35419C] focus-within:ring-2 focus-within:ring-indigo-100',
                                isChatEmpty ? 'shadow-md' : 'shadow-sm',
                            ]"
                        >
                            <input
                                ref="ingredientInput"
                                v-model="inputIngredients"
                                @input="inputError = ''"
                                :disabled="isLoadingAI"
                                type="text"
                                placeholder="Ketik minimal 3 bahan dipisah koma (cth: Tepung terigu, matcha, mentega)..."
                                class="flex-1 bg-transparent border-0 focus:ring-0 text-sm px-3.5 py-2 font-medium text-slate-800 placeholder-slate-400"
                            >
                            <button
                                type="submit"
                                :disabled="isLoadingAI || !inputIngredients.trim()"
                                class="bg-[#35419C] hover:bg-[#283280] text-white p-3 rounded-xl transition disabled:opacity-40 shrink-0"
                                title="Generate Ide Inovasi"
                            >
                                <Send class="w-4 h-4" />
                            </button>
                        </form>

                        <!-- Validasi Inline (Minimal 3 Bahan) -->
                        <p v-if="inputError" class="mt-2 text-xs font-semibold text-red-600 flex items-center gap-1.5 px-1">
                            <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ inputError }}</span>
                        </p>

                        <!-- Quick Chips & Onboarding Tooltip (Hanya saat form di tengah layar) -->
                        <div v-if="isChatEmpty" class="mt-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-center gap-2">
                                <button
                                    v-for="sample in quickSamples"
                                    :key="sample"
                                    type="button"
                                    @click="applySample(sample)"
                                    class="text-xs font-medium text-slate-600 hover:text-[#35419C] bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-200 px-3 py-1.5 rounded-full transition"
                                >
                                    {{ sample }}
                                </button>
                            </div>

                            <div
                                v-if="showOnboardingTip"
                                class="max-w-lg mx-auto bg-indigo-50/70 border border-indigo-100 rounded-xl px-3.5 py-2.5 flex items-start justify-between gap-3 text-left"
                            >
                                <div class="flex items-start gap-2 text-xs text-slate-600 leading-relaxed">
                                    <Info class="w-4 h-4 text-[#35419C] shrink-0 mt-0.5" />
                                    <span>
                                        <strong class="text-[#35419C]">Panduan cepat:</strong> Pisahkan tiap bahan dengan koma (<code>,</code>). Buka ikon menu di kiri atas kapan saja untuk melihat riwayat resep Anda.
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    @click="dismissOnboardingTip"
                                    class="text-slate-400 hover:text-slate-600 p-0.5 shrink-0"
                                    title="Tutup panduan"
                                >
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- SPACER BAWAH: Mengembang saat kosong agar input tepat di tengah, menyusut ke 0 saat chat/loading dimulai -->
                <div
                    :class="[
                        'basis-0 shrink-0 transition-[flex-grow] duration-500 ease-out',
                        isChatEmpty ? 'grow-[1.25]' : 'grow-0',
                    ]"
                ></div>

            </div>
        </div>

        <!-- TOAST NOTIFIKASI FLASH -->
        <div v-if="notification.show" class="fixed top-20 right-4 md:right-6 z-[70] max-w-sm">
            <div
                :class="[
                    'px-4 py-3 rounded-xl shadow-lg border flex items-center gap-2.5',
                    notification.type === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                        : 'bg-red-50 border-red-200 text-red-800',
                ]"
            >
                <CheckCircle2 v-if="notification.type === 'success'" class="w-5 h-5 shrink-0" />
                <XCircle v-else class="w-5 h-5 shrink-0" />
                <span class="text-sm font-semibold">{{ notification.message }}</span>
            </div>
        </div>

        <!-- MODAL PAYWALL -->
        <div v-if="showProModal" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-2xl p-6 text-center shadow-xl border border-slate-200">
                <div class="mx-auto w-14 h-14 bg-indigo-50 text-[#35419C] rounded-2xl flex items-center justify-center mb-4">
                    <Siren class="w-7 h-7" />
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">{{ proModalConfig.title }}</h3>
                <p class="text-xs text-slate-500 font-medium mb-6 px-2 leading-relaxed">{{ proModalConfig.desc }}</p>
                <div class="space-y-2.5">
                    <Link
                        :href="route('upgrade')"
                        class="w-full py-3 bg-[#35419C] hover:bg-[#283280] text-white text-sm font-semibold rounded-xl flex justify-center transition"
                    >
                        Upgrade ke GuBah Pro
                    </Link>
                    <button
                        type="button"
                        @click="showProModal = false"
                        class="w-full py-2.5 bg-white hover:bg-slate-50 text-slate-600 text-sm font-semibold border border-slate-200 rounded-xl transition"
                    >
                        Nanti dulu
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL PROFIL -->
        <div v-if="showProfileModal" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProfileModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-2xl p-6 text-center shadow-xl border border-slate-200">
                <button type="button" @click="showProfileModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600">
                    <X class="w-5 h-5" />
                </button>

                <div class="mx-auto w-20 h-20 bg-[#35419C] text-white rounded-full flex items-center justify-center text-3xl font-extrabold mb-4 overflow-hidden border-4 border-slate-100">
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </div>

                <h3 class="text-lg font-bold text-slate-900">{{ user.name }}</h3>
                <p class="text-sm text-slate-500 font-medium mb-2">{{ user.email }}</p>

                <div class="flex justify-center mb-5">
                    <span
                        v-if="user.role === 'premium' || user.role === 'admin'"
                        class="bg-orange-50 text-orange-600 border border-orange-200 text-xs font-bold px-3 py-1 rounded-full inline-flex items-center gap-1"
                    >
                        <Crown class="w-3.5 h-3.5" /> {{ user.role === 'admin' ? 'SUPERADMIN' : 'GUBAH PRO' }}
                    </span>
                    <span v-else class="bg-slate-100 text-slate-600 text-xs font-bold px-3 py-1 rounded-full">
                        FREE ACCOUNT
                    </span>
                </div>

                <div class="space-y-2.5">
                    <Link
                        v-if="user.role === 'free'"
                        :href="route('upgrade')"
                        class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 rounded-xl flex items-center justify-center gap-2 text-sm transition"
                    >
                        <Crown class="w-4 h-4" /> Upgrade ke GuBah Pro
                    </Link>
                    <Link
                        :href="route('settings')"
                        class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition flex items-center justify-center gap-2"
                    >
                        <Settings class="w-4 h-4" /> Buka Pengaturan Akun
                    </Link>
                </div>
            </div>
        </div>

    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 20px;
}
</style>