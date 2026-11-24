<script setup>
import { ref, computed, nextTick, watch } from 'vue'; 
import { Head, usePage, Link } from '@inertiajs/vue3';
import { Send, Menu, Search, MessageSquarePlus, Settings, X, Crown, Siren } from 'lucide-vue-next';

// Properti dari Laravel (Auth & DB History)
const page = usePage();
const user = computed(() => page.props.auth.user);
const rawHistory = ref(page.props.chatHistory || []);

// State UI
const showSidebar = ref(false);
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

// Computed: Filter Riwayat Chat (Berdasarkan bahan atau nama resep)
const filteredHistory = computed(() => {
    if (!searchQuery.value) return rawHistory.value;
    const q = searchQuery.value.toLowerCase();
    return rawHistory.value.filter(item => {
        const bahan = item.ingredients.toLowerCase();
        const namaResep = item.ai_response?.nama_resep?.toLowerCase() || '';
        return bahan.includes(q) || namaResep.includes(q);
    });
});

// Load Riwayat Chat ke Layar Utama
const loadHistoryChat = (historyItem) => {
    messages.value = [
        { role: 'user', content: historyItem.ingredients },
        { role: 'ai', content: historyItem.ai_response, type: 'recipe' }
    ];
    showSidebar.value = false; // Tutup sidebar setelah memilih
    scrollToBottom();
};

// Tombol Inovasi Baru (Kosongkan Layar)
const startNewChat = () => {
    messages.value = [];
    showSidebar.value = false;
};

// Logika Scroll
const scrollToBottom = async () => {
    await nextTick();
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};

// Eksekusi API AI (Input Baru)
const sendIngredients = async () => {
    if (!inputIngredients.value.trim()) return;

    messages.value = []; // Reset layar untuk chat baru
    const payload = inputIngredients.value;
    messages.value.push({ role: 'user', content: payload });
    inputIngredients.value = '';
    
    isLoadingAI.value = true;
    loadingText.value = loadingPhrases[Math.floor(Math.random() * loadingPhrases.length)];
    scrollToBottom();

    try {
        const response = await window.axios.post(route('ideation.generate'), { ingredients: payload });
        const aiData = response.data;
        
        messages.value.push({ role: 'ai', content: aiData, type: 'recipe' });
        
        // Simpan ke history lokal agar sidebar langsung terupdate tanpa refresh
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

    <!-- Container Utama: Mode Mobile-First (max-w-lg) -->
    <div class="h-screen bg-slate-50 flex flex-col max-w-lg mx-auto relative shadow-2xl overflow-hidden">
        
        <!-- SIDEBAR (BURGER MENU OVERLAY) -->
        <div v-if="showSidebar" class="absolute inset-0 z-50 flex">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showSidebar = false"></div>
            
            <!-- Drawer Sidebar -->
            <div class="relative w-[80%] max-w-[300px] bg-slate-50 h-full flex flex-col shadow-2xl animate-in slide-in-from-left duration-300">
                
                <!-- Sidebar Header: Logo & Search -->
                <div class="p-4 bg-white border-b border-slate-200 flex items-center justify-between">
                    <img src="/images/Logo with Text.png" alt="GuBah" class="h-7 object-contain">
                    <button @click="showSearch = !showSearch" class="text-slate-500 hover:text-[#35419C] transition p-1 bg-slate-100 rounded-full">
                        <Search class="w-5 h-5" />
                    </button>
                </div>

                <!-- Input Search (Muncul saat icon Kaca Pembesar diklik) -->
                <div v-if="showSearch" class="px-4 py-3 bg-white border-b border-slate-100">
                    <input v-model="searchQuery" type="text" placeholder="Cari resep (cth: Udang)..." class="w-full text-sm py-2 px-3 bg-slate-100 border-transparent rounded-xl focus:border-[#35419C] focus:ring-[#35419C]">
                </div>

                <!-- Tombol Inovasi Baru -->
                <div class="p-4">
                    <button @click="startNewChat" class="w-full bg-[#35419C] hover:bg-[#283280] text-white font-bold py-3 rounded-xl transition flex items-center justify-center shadow-md">
                        <MessageSquarePlus class="w-5 h-5 mr-2" /> Inovasi Baru
                    </button>
                </div>

                <!-- List Riwayat History -->
                <div class="flex-1 overflow-y-auto px-4 pb-4 space-y-2">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 mt-2">Riwayat Inovasi Anda</p>
                    
                    <div v-if="filteredHistory.length === 0" class="text-center text-xs text-slate-400 py-4">Belum ada riwayat.</div>

                    <button v-for="item in filteredHistory" :key="item.created_at" @click="loadHistoryChat(item)" class="w-full text-left p-3 bg-white border border-slate-200 rounded-xl hover:border-[#35419C] hover:shadow-sm transition group">
                        <p class="text-sm font-bold text-slate-800 truncate group-hover:text-[#35419C]">{{ item.ai_response?.nama_resep || 'Resep Terputus' }}</p>
                        <p class="text-[11px] text-slate-500 truncate mt-0.5"><span class="font-semibold text-slate-400">Bahan:</span> {{ item.ingredients }}</p>
                    </button>
                </div>

                <!-- Sidebar Footer: Upgrade & Settings -->
                <div class="p-4 bg-white border-t border-slate-200 space-y-3">
                    <button v-if="user.role === 'free'" class="w-full bg-gradient-to-r from-orange-400 to-orange-500 text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center relative overflow-hidden">
                        <span class="mr-2 z-10">Upgrade ke GuBah Pro</span>
                        <img src="/images/Logo.png" class="w-5 h-5 z-10 brightness-0 invert opacity-90" alt="Pro">
                    </button>

                    <div class="flex items-center justify-between pt-2">
                        <div class="flex items-center space-x-2 overflow-hidden">
                            <!-- DIV AVATAR SIDEBAR YANG DIPERBARUI -->
                            <div class="w-8 h-8 bg-indigo-100 text-[#35419C] rounded-full flex justify-center items-center font-bold text-sm shrink-0 overflow-hidden">
                                <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                                <span v-else>{{ user.name.charAt(0) }}</span>
                            </div>
                            <!-- END AVATAR -->
                            
                            <div class="truncate">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ user.name }}</p>
                                <p class="text-[10px] font-semibold text-orange-500 uppercase">{{ user.role }}</p>
                            </div>
                        </div>
                        
                        <!-- Link ke Halaman Settings Asli -->
                        <Link :href="route('settings')" class="p-2 text-slate-400 hover:text-[#35419C] bg-slate-50 rounded-full transition">
                            <Settings class="w-5 h-5" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- HEADER UTAMA (Dashboard) -->
        <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 z-30 shadow-sm flex items-center justify-between">
            <div class="flex items-center">
                <!-- Burger Menu Icon -->
                <button @click="showSidebar = true" class="mr-3 p-1.5 text-slate-500 hover:bg-slate-100 rounded-lg transition">
                    <Menu class="w-6 h-6" />
                </button>
                <div>
                    <h1 class="text-xl font-extrabold text-[#35419C] leading-none">GuBah</h1>
                    <p class="text-[10px] font-bold text-orange-500 uppercase tracking-widest mt-0.5">{{ user.role }} ACCOUNT</p>
                </div>
            </div>
            
            <!-- Avatar Klik -> Pop Up Profil -->
            <button @click="showProfileModal = true" class="w-9 h-9 bg-[#35419C] rounded-full flex items-center justify-center text-white font-bold shadow-sm overflow-hidden border border-slate-200">
                <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                <span v-else>{{ user.name.charAt(0) }}</span>
            </button>
        </header>

        <!-- AREA CHAT (Sisanya mirip seperti sprint sebelumnya, dengan penyesuaian styling) -->
        <main ref="chatContainer" class="flex-1 overflow-y-auto p-4 space-y-6 pb-32">
            
            <!-- Welcome Screen jika kosong -->
            <div v-if="messages.length === 0" class="flex flex-col items-center justify-center h-full text-center px-4 space-y-4 opacity-50 mt-10">
                <img src="/images/Logo.png" class="w-16 h-16 grayscale opacity-60" alt="GuBah">
                <p class="text-sm font-semibold text-slate-500">Mulai inovasi baru atau buka Sidebar (Kiri atas) untuk melihat riwayat resep Anda.</p>
            </div>

            <!-- Looping Messages -->
            <div v-for="(msg, idx) in messages" :key="idx" :class="['flex', msg.role === 'user' ? 'justify-end' : 'justify-start']">
                
                <!-- BUBBLE USER -->
                <div v-if="msg.role === 'user'" class="bg-[#35419C] text-white px-5 py-3.5 rounded-[24px] rounded-br-sm max-w-[85%] shadow-md">
                    <p class="text-sm font-medium leading-relaxed">{{ msg.content }}</p>
                </div>

                <!-- BUBBLE AI -->
                <div v-else-if="msg.role === 'ai'" class="flex flex-col items-start w-full">
                    <div v-if="msg.type === 'error'" class="bg-red-50 text-red-600 px-4 py-3 rounded-2xl text-sm font-medium border border-red-200">
                        {{ msg.content }}
                    </div>

                    <div v-else class="text-[#35419C] text-sm w-full">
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

                        <!-- TOMBOL ACTION (Free vs Premium) -->
                        <div v-if="idx === messages.length - 1" class="mt-4">
                            <div v-if="user.role === 'free'" class="flex flex-col space-y-2.5">
                                <button @click="triggerPaywallHook('packaging')" class="bg-[#4854A6] hover:bg-[#35419C] text-white text-sm font-semibold py-3.5 rounded-full w-full shadow-sm">Packagingnya gimana ?</button>
                                <button @click="triggerPaywallHook('hpp')" class="bg-[#4854A6] hover:bg-[#35419C] text-white text-sm font-semibold py-3.5 rounded-full w-full shadow-sm">100 Porsi, Jual Berapa ?</button>
                            </div>
                            <div v-else class="flex justify-center mt-6">
                                <Link :href="route('premium.kalkulator')" method="post" :data="{ recipe: msg.content }" as="button" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-8 py-3.5 rounded-full shadow-lg shadow-orange-200 w-full flex justify-center items-center">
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
        </main>

        <!-- INPUT BAWAH -->
        <div class="absolute bottom-0 w-full bg-gradient-to-t from-white via-white to-transparent pt-6 pb-4 px-4 z-20">
            <div class="relative max-w-lg mx-auto bg-white rounded-full shadow-[0_8px_30px_rgb(0,0,0,0.12)] border border-slate-100 p-1.5 flex items-center">
                <input v-model="inputIngredients" @keyup.enter="sendIngredients" :disabled="isLoadingAI" type="text" placeholder="Ketik bahan: Udang, Keju..." class="flex-1 bg-transparent border-0 focus:ring-0 text-sm px-4 font-medium text-slate-700 placeholder-slate-400">
                <button @click="sendIngredients" :disabled="isLoadingAI" class="bg-[#35419C] hover:bg-[#283280] text-white p-3 rounded-full transition disabled:opacity-50">
                    <Send class="w-4 h-4" />
                </button>
            </div>
        </div>

        <!-- MODAL PAYWALL (Sudah ada, tidak diubah fungsinya) -->
        <div v-if="showProModal" class="absolute inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-[24px] p-6 text-center shadow-2xl animate-in fade-in zoom-in duration-200">
                <div class="mx-auto w-16 h-16 bg-indigo-50 text-[#35419C] rounded-2xl flex items-center justify-center mb-4"><Siren class="w-8 h-8" /></div>
                <h3 class="text-[17px] font-bold text-slate-900 mb-2">{{ proModalConfig.title }}</h3>
                <p class="text-xs text-slate-500 font-medium mb-6 px-2 leading-relaxed">{{ proModalConfig.desc }}</p>
                <div class="space-y-3">
                    <button class="w-full py-3.5 bg-[#35419C] text-white text-sm font-semibold rounded-xl">Upgrade ke PRO Sekarang</button>
                    <button @click="showProModal = false" class="w-full py-3.5 bg-white text-slate-600 text-sm font-semibold border border-slate-200 rounded-xl">Skip dulu!</button>
                </div>
            </div>
        </div>

        <div v-if="showProfileModal" class="absolute inset-0 z-50 flex items-center justify-center p-4">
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
                    <span v-if="user.role === 'premium'" class="bg-orange-100 text-orange-600 text-xs font-bold px-3 py-1 rounded-full flex items-center"><Crown class="w-3 h-3 mr-1"/> PREMIUM ACCOUNT</span>
                    <span v-else class="bg-slate-100 text-slate-600 text-xs font-bold px-3 py-1 rounded-full">FREE ACCOUNT</span>
                </div>
                
                <div class="space-y-2">
                    <!-- Tombol Upgrade Spesial untuk User Free di Profil -->
                    <button v-if="user.role === 'free'" class="w-full bg-gradient-to-r from-orange-400 to-orange-500 text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center relative overflow-hidden transition hover:from-orange-500 hover:to-orange-600">
                        <span class="mr-2 z-10 text-sm">Upgrade ke GuBah Pro</span>
                        <img src="/images/Logo.png" class="w-5 h-5 z-10 brightness-0 invert opacity-90" alt="Pro">
                    </button>

                    <Link :href="route('settings')" class="w-full py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl transition flex items-center justify-center border border-slate-200">
                        <Settings class="w-4 h-4 mr-2" /> Buka Pengaturan Akun
                    </Link>
                </div>
            </div>
        </div>

    </div>
</template>