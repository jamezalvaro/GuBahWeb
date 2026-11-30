<script setup>
import { ref, computed, nextTick, onMounted } from 'vue'; 
import { Head, usePage, Link } from '@inertiajs/vue3';
import { Send, Menu, Search, MessageSquarePlus, Settings, X, Crown, Siren, Shield } from 'lucide-vue-next';

// Properti dari Laravel
const page = usePage();
const user = computed(() => page.props.auth.user);
const rawHistory = ref(page.props.chatHistory || []);

// Logika Deteksi Layar (Otomatis Buka Sidebar di PC, Tutup di HP)
const showSidebar = ref(false);
onMounted(() => {
    if (window.innerWidth >= 768) {
        showSidebar.value = true;
    }
});

// State UI
const showSearch = ref(false);
const searchQuery = ref('');
const showProfileModal = ref(false);
const showProModal = ref(false);
const proModalConfig = ref({ title: '', desc: '' });

// State Chat
const messages = ref([]);
const inputIngredients = ref('');
const isLoadingAI = ref(false);
const isLoadingHook = ref(false);
const chatContainer = ref(null);
const loadingText = ref('');
const loadingPhrases = ['Sedang mencampur bahan', 'Memilih racikan terbaik', 'Merumuskan inovasi'];

// Computed: Filter Riwayat Chat
const filteredHistory = computed(() => {
    if (!searchQuery.value) return rawHistory.value;
    const q = searchQuery.value.toLowerCase();
    return rawHistory.value.filter(item => {
        const bahan = item.ingredients.toLowerCase();
        const namaResep = item.ai_response?.nama_resep?.toLowerCase() || '';
        return bahan.includes(q) || namaResep.includes(q);
    });
});

const loadHistoryChat = (historyItem) => {
    messages.value = [
        { role: 'user', content: historyItem.ingredients },
        { role: 'ai', content: historyItem.ai_response, type: 'recipe' }
    ];
    // Tutup sidebar di HP setelah klik, biarkan terbuka di PC
    if (window.innerWidth < 768) showSidebar.value = false;
    scrollToBottom();
};

const startNewChat = () => {
    messages.value = [];
    if (window.innerWidth < 768) showSidebar.value = false;
};

const scrollToBottom = async () => {
    await nextTick();
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};

const sendIngredients = async () => {
    if (!inputIngredients.value.trim()) return;

    const payload = inputIngredients.value;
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
            created_at: new Date().toISOString()
        });
    } catch (error) {
        if (error.response?.data?.is_pro_trigger) {
            triggerPaywallHook('injection');
        } else {
            messages.value.push({ role: 'ai', content: error.response?.data?.error || 'Koneksi terputus.', type: 'error' });
        }
    } finally {
        isLoadingAI.value = false;
        scrollToBottom();
    }
};

const triggerPaywallHook = (hookType) => {
    isLoadingHook.value = true;
    setTimeout(() => {
        isLoadingHook.value = false;
        if (hookType === 'packaging') proModalConfig.value = { title: 'Jangan salah Packaging!', desc: 'Saran Packaging eksklusif PRO.' };
        else if (hookType === 'hpp') proModalConfig.value = { title: 'Hitung HPP Presisi!', desc: 'Hitungan modal eksklusif PRO.' };
        else if (hookType === 'injection') proModalConfig.value = { title: 'Akses Fitur Premium', desc: 'Kamu mencoba meminta fitur PRO. Upgrade sekarang!' };
        showProModal.value = true;
    }, 1500);
};
</script>

<template>
    <Head title="GuBah - Dashboard" />

    <!-- 1. WRAPPER UTAMA: Lebar penuh, menyamping (row) di Desktop -->
    <div class="h-screen bg-slate-50 flex w-full relative overflow-hidden font-sans">
        
        <!-- ========================================== -->
        <!-- 2. SIDEBAR KIRI (HP: Overlay, PC: Push Layout) -->
        <!-- ========================================== -->
        
        <!-- Backdrop: Hanya muncul di HP (md:hidden) -->
        <div v-if="showSidebar" class="md:hidden absolute inset-0 bg-slate-900/40 backdrop-blur-sm z-40" @click="showSidebar = false"></div>
        
        <!-- Area Sidebar -->
        <aside :class="[
            'absolute md:relative z-50 w-[280px] bg-slate-50 h-full flex flex-col shadow-2xl md:shadow-none border-r border-slate-200 transition-all duration-300 ease-in-out shrink-0',
            showSidebar ? 'translate-x-0 md:ml-0' : '-translate-x-full md:-ml-[280px]'
        ]">
            <!-- Sidebar Header -->
            <div class="p-4 bg-white border-b border-slate-200 flex items-center justify-between">
                <img src="/images/Logo with Text.png" alt="GuBah" class="h-6 object-contain">
                <div class="flex items-center">
                    <button @click="showSearch = !showSearch" class="text-slate-500 hover:text-[#35419C] transition p-1 bg-slate-100 rounded-lg mr-2">
                        <Search class="w-5 h-5" />
                    </button>
                    <!-- Tombol Silang: Hanya tampil di HP -->
                    <button @click="showSidebar = false" class="md:hidden text-slate-500 hover:text-red-500 p-1 bg-slate-100 rounded-lg">
                        <X class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <!-- Input Search -->
            <div v-if="showSearch" class="px-4 py-3 bg-white border-b border-slate-100">
                <input v-model="searchQuery" type="text" placeholder="Cari resep (cth: Udang)..." class="w-full text-sm py-2 px-3 bg-slate-100 border-transparent rounded-xl focus:ring-[#35419C]">
            </div>

            <!-- Tombol Inovasi Baru -->
            <div class="p-4">
                <button @click="startNewChat" class="w-full bg-[#35419C] hover:bg-[#283280] text-white font-bold py-3 rounded-xl transition flex items-center justify-center shadow-md">
                    <MessageSquarePlus class="w-5 h-5 mr-2" /> Inovasi Baru
                </button>
            </div>

            <!-- List Riwayat History -->
            <div class="flex-1 overflow-y-auto px-4 pb-4 space-y-2 custom-scrollbar">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 mt-2">Riwayat Inovasi Anda</p>
                <div v-if="filteredHistory.length === 0" class="text-center text-xs text-slate-400 py-4">Belum ada riwayat.</div>
                <button v-for="item in filteredHistory" :key="item.created_at" @click="loadHistoryChat(item)" class="w-full text-left p-3 bg-white border border-slate-200 rounded-xl hover:border-[#35419C] hover:shadow-sm transition group">
                    <p class="text-sm font-bold text-slate-800 truncate group-hover:text-[#35419C]">{{ item.ai_response?.nama_resep || 'Resep Terputus' }}</p>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5"><span class="font-semibold text-slate-400">Bahan:</span> {{ item.ingredients }}</p>
                </button>
            </div>

            <!-- Sidebar Footer -->
            <div class="p-4 bg-white border-t border-slate-200 space-y-3">
                <Link v-if="user.role === 'admin'" :href="route('admin.dashboard')" class="w-full py-3 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-bold rounded-xl border border-red-200 shadow-sm flex items-center justify-center transition">
                    <Shield class="w-4 h-4 mr-2" /> Panel Superadmin
                </Link>

                <Link v-if="user.role === 'free'" :href="route('upgrade')" class="w-full bg-gradient-to-r from-orange-400 to-orange-500 text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center relative overflow-hidden transition hover:from-orange-500 hover:to-orange-600">
                    <span class="mr-2 z-10 text-sm">Upgrade ke GuBah Pro</span>
                    <img src="/images/Logo.png" class="w-5 h-5 z-10 brightness-0 invert opacity-90" alt="Pro">
                </Link>

                <div class="flex items-center justify-between pt-2">
                    <div class="flex items-center space-x-2 overflow-hidden">
                        <div class="w-8 h-8 bg-indigo-100 text-[#35419C] rounded-full flex justify-center items-center font-bold text-sm shrink-0 overflow-hidden">
                            <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                            <span v-else>{{ user.name.charAt(0) }}</span>
                        </div>
                        <div class="truncate">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ user.name }}</p>
                            <p class="text-[10px] font-semibold text-orange-500 uppercase">{{ user.role }}</p>
                        </div>
                    </div>
                    <Link :href="route('settings')" class="p-2 text-slate-400 hover:text-[#35419C] bg-slate-50 rounded-full transition">
                        <Settings class="w-5 h-5" />
                    </Link>
                </div>
            </div>
        </aside>

        <!-- ========================================== -->
        <!-- 3. AREA KANAN (CHAT & HEADER) -->
        <!-- ========================================== -->
        <div class="flex-1 flex flex-col min-w-0 h-screen relative bg-slate-50 transition-all duration-300">
            
            <!-- Header Utama Area Kanan -->
            <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 z-30 shadow-sm flex items-center justify-between shrink-0">
                <div class="flex items-center">
                    <!-- Tombol Burger: Selalu tampil agar bisa buka/tutup Sidebar di PC maupun HP -->
                    <button @click="showSidebar = !showSidebar" class="mr-3 p-1.5 text-slate-500 hover:bg-slate-100 rounded-lg transition">
                        <Menu class="w-6 h-6" />
                    </button>
                    <div>
                        <h1 class="text-xl font-extrabold text-[#35419C] leading-none">GuBah</h1>
                        <p class="text-[10px] font-bold text-orange-500 uppercase tracking-widest mt-0.5">{{ user.role }} ACCOUNT</p>
                    </div>
                </div>
                
                <button @click="showProfileModal = true" class="w-9 h-9 bg-[#35419C] rounded-full flex items-center justify-center text-white font-bold shadow-sm overflow-hidden border border-slate-200">
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </button>
            </header>

            <!-- Area Chat Scrollable -->
            <main ref="chatContainer" class="flex-1 overflow-y-auto p-4 custom-scrollbar pb-32">
                <!-- PEMBUNGKUS TENGAH (Fokus Chat) -->
                <div class="max-w-3xl mx-auto w-full space-y-6">
                    
                    <!-- Welcome Screen -->
                    <div v-if="messages.length === 0" class="flex flex-col items-center justify-center h-[60vh] text-center px-4 space-y-4 opacity-50">
                        <img src="/images/Logo.png" class="w-16 h-16 grayscale opacity-60" alt="GuBah">
                        <p class="text-sm font-semibold text-slate-500 max-w-sm">Mulai inovasi baru atau buka Sidebar untuk melihat riwayat resep Anda.</p>
                    </div>

                    <!-- Looping Messages -->
                    <div v-for="(msg, idx) in messages" :key="idx" :class="['flex', msg.role === 'user' ? 'justify-end' : 'justify-start']">
                        
                        <!-- BUBBLE USER -->
                        <div v-if="msg.role === 'user'" class="bg-[#35419C] text-white px-5 py-3.5 rounded-[24px] rounded-br-sm max-w-[85%] md:max-w-[70%] shadow-md">
                            <p class="text-sm font-medium leading-relaxed">{{ msg.content }}</p>
                        </div>

                        <!-- BUBBLE AI -->
                        <div v-else-if="msg.role === 'ai'" class="flex flex-col items-start w-full md:max-w-[90%]">
                            <div v-if="msg.type === 'error'" class="bg-red-50 text-red-600 px-4 py-3 rounded-2xl text-sm font-medium border border-red-200">
                                {{ msg.content }}
                            </div>

                            <div v-else class="text-[#35419C] text-sm w-full bg-white p-5 rounded-3xl shadow-sm border border-slate-200">
                                <h3 class="font-semibold text-[16px] mb-1">Ide Inovasi : {{ msg.content.nama_resep }}</h3>
                                <div class="flex items-center text-xs font-semibold text-orange-500 mb-4 bg-orange-50 w-fit px-2.5 py-1 rounded-md border border-orange-100">
                                    Estimasi: {{ msg.content.waktu_total }}
                                </div>
                                
                                <p class="font-semibold mb-1.5 flex items-center"><span class="w-1.5 h-1.5 bg-[#35419C] rounded-full mr-2"></span> Bahan Lengkap :</p>
                                <ul class="list-disc list-inside mb-4 pl-3 text-slate-700 font-medium">
                                    <li v-for="bahan in msg.content.bahan_lengkap" :key="bahan">{{ bahan }}</li>
                                </ul>

                                <p class="font-semibold mb-1.5 flex items-center"><span class="w-1.5 h-1.5 bg-[#35419C] rounded-full mr-2"></span> Alat Masak :</p>
                                <ul class="list-disc list-inside mb-4 pl-3 text-slate-700 font-medium">
                                    <li v-for="alat in msg.content.alat_dibutuhkan" :key="alat">{{ alat }}</li>
                                </ul>

                                <p class="font-semibold mb-2 flex items-center"><span class="w-1.5 h-1.5 bg-[#35419C] rounded-full mr-2"></span> Cara Pembuatan :</p>
                                <ul class="list-decimal list-inside mb-6 pl-3 text-slate-700 font-medium space-y-2 leading-relaxed">
                                    <li v-for="langkah in msg.content.langkah_langkah" :key="langkah">{{ langkah }}</li>
                                </ul>

                                <!-- TOMBOL ACTION -->
                                <div v-if="idx === messages.length - 1" class="mt-4 pt-4 border-t border-slate-100">
                                    <div v-if="user.role === 'free'" class="flex flex-col md:flex-row md:space-x-4 space-y-2.5 md:space-y-0">
                                        <button @click="triggerPaywallHook('packaging')" class="bg-[#4854A6] hover:bg-[#35419C] text-white text-sm font-semibold py-3.5 px-6 rounded-full w-full shadow-sm">Packagingnya gimana ?</button>
                                        <button @click="triggerPaywallHook('hpp')" class="bg-[#4854A6] hover:bg-[#35419C] text-white text-sm font-semibold py-3.5 px-6 rounded-full w-full shadow-sm">100 Porsi, Jual Berapa ?</button>
                                    </div>
                                    <div v-else class="flex justify-center md:justify-start">
                                        <Link :href="route('premium.kalkulator')" method="post" :data="{ recipe: msg.content }" as="button" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-8 py-3.5 rounded-full shadow-lg shadow-orange-200 w-full md:w-auto flex justify-center items-center">
                                            Analisis Cuan (HPP & Strategi)
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="isLoadingAI" class="flex flex-col mb-4">
                        <div class="flex flex-row items-center px-4 py-2.5 text-[#35419C] bg-indigo-50/50 rounded-2xl w-fit border border-indigo-100/50">
                            <div class="flex flex-row space-x-1 items-center mr-2.5 pb-0.5">
                                <div class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0s"></div>
                                <div class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0.15s"></div>
                                <div class="w-1.5 h-1.5 bg-[#35419C] rounded-full animate-bounce" style="animation-delay: 0.3s"></div>
                            </div>
                            <span class="text-sm font-medium italic">{{ loadingText }}</span>
                        </div>
                    </div>
                </div>
            </main>

            <!-- INPUT BAWAH -->
            <!-- Gradient tetap ada agar terlihat cantik saat scroll -->
            <div class="absolute bottom-0 w-full bg-gradient-to-t from-slate-50 via-slate-50 to-transparent pt-6 pb-4 px-4 z-20">
                <div class="max-w-3xl mx-auto relative bg-white rounded-full shadow-[0_8px_30px_rgb(0,0,0,0.12)] border border-slate-200 p-1.5 flex items-center">
                    <input v-model="inputIngredients" @keyup.enter="sendIngredients" :disabled="isLoadingAI" type="text" placeholder="Ketik bahan: Udang, Keju..." class="flex-1 bg-transparent border-0 focus:ring-0 text-sm px-4 font-medium text-slate-700 placeholder-slate-400">
                    <button @click="sendIngredients" :disabled="isLoadingAI" class="bg-[#35419C] hover:bg-[#283280] text-white p-3 rounded-full transition disabled:opacity-50">
                        <Send class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL PAYWALL & PROFIL (Tetap Sama Persis) -->
        <div v-if="showProModal" class="absolute inset-0 z-[70] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-[24px] p-6 text-center shadow-2xl animate-in fade-in zoom-in duration-200">
                <div class="mx-auto w-16 h-16 bg-indigo-50 text-[#35419C] rounded-2xl flex items-center justify-center mb-4"><Siren class="w-8 h-8" /></div>
                <h3 class="text-[17px] font-bold text-slate-900 mb-2">{{ proModalConfig.title }}</h3>
                <p class="text-xs text-slate-500 font-medium mb-6 px-2 leading-relaxed">{{ proModalConfig.desc }}</p>
                <div class="space-y-3">
                    <Link :href="route('upgrade')" class="w-full py-3.5 bg-[#35419C] text-white text-sm font-semibold rounded-xl flex justify-center">Upgrade ke PRO Sekarang</Link>
                    <button @click="showProModal = false" class="w-full py-3.5 bg-white text-slate-600 text-sm font-semibold border border-slate-200 rounded-xl">Skip dulu!</button>
                </div>
            </div>
        </div>

        <div v-if="showProfileModal" class="absolute inset-0 z-[70] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProfileModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-[24px] p-6 text-center shadow-2xl animate-in fade-in zoom-in duration-200">
                <button @click="showProfileModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600"><X class="w-5 h-5"/></button>
                
                <div class="mx-auto w-20 h-20 bg-[#35419C] text-white rounded-full flex items-center justify-center text-3xl font-extrabold mb-4 shadow-lg overflow-hidden border-4 border-white">
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </div>
                
                <h3 class="text-lg font-bold text-slate-900">{{ user.name }}</h3>
                <p class="text-sm text-slate-500 font-medium mb-1">{{ user.email }}</p>
                
                <div class="flex justify-center mt-2 mb-5">
                    <span v-if="user.role === 'premium' || user.role === 'admin'" class="bg-orange-100 text-orange-600 text-xs font-bold px-3 py-1 rounded-full flex items-center"><Crown class="w-3 h-3 mr-1"/> PREMIUM ACCOUNT</span>
                    <span v-else class="bg-slate-100 text-slate-600 text-xs font-bold px-3 py-1 rounded-full">FREE ACCOUNT</span>
                </div>
                
                <div class="space-y-2">
                    <Link v-if="user.role === 'free'" :href="route('upgrade')" class="w-full bg-gradient-to-r from-orange-400 to-orange-500 text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center relative overflow-hidden transition hover:from-orange-500 hover:to-orange-600">
                        <span class="mr-2 z-10 text-sm">Upgrade ke GuBah Pro</span>
                        <img src="/images/Logo.png" class="w-5 h-5 z-10 brightness-0 invert opacity-90" alt="Pro">
                    </Link>
                    <Link :href="route('settings')" class="w-full py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl transition flex items-center justify-center border border-slate-200">
                        <Settings class="w-4 h-4 mr-2" /> Buka Pengaturan Akun
                    </Link>
                </div>
            </div>
        </div>

    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: #cbd5e1;
  border-radius: 20px;
}
</style>