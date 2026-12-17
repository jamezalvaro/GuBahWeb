<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Head, useForm, usePage, Link, router } from '@inertiajs/vue3';
import {
    Users,
    Crown,
    Banknote,
    Cpu,
    Edit,
    Check,
    X,
    Trash2,
    UserPlus,
    Menu,
    Search,
    Settings,
    MessageSquare,
    AlertTriangle,
    CheckCircle2,
    XCircle,
    Ban,
    ShieldCheck,
    Receipt,
    Calendar,
    Lock,
} from 'lucide-vue-next';

const props = defineProps({
    users: { type: Object, required: true },
    transactions: { type: Object, default: null },
    transactionError: { type: String, default: null },
    filters: { type: Object, required: true },
    stats: { type: Object, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const formatRupiah = (angka) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(angka || 0);
};

const formatNumber = (angka) => {
    return new Intl.NumberFormat('id-ID').format(angka || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const showSidebar = ref(false);
const showProfileModal = ref(false);
const activeTab = ref(props.filters.tab || 'users');
const searchQuery = ref(props.filters.search || '');
const selectedMonth = ref(props.filters.month || '');
const selectedTxStatus = ref(props.filters.tx_status || 'all');

onMounted(() => {
    if (window.innerWidth >= 768) {
        showSidebar.value = true;
    }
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

const applyFilters = (overrides = {}) => {
    router.get(
        route('admin.dashboard'),
        {
            tab: overrides.tab ?? activeTab.value,
            search: overrides.search ?? searchQuery.value,
            month: overrides.month ?? selectedMonth.value,
            tx_status: overrides.tx_status ?? selectedTxStatus.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

let searchTimer = null;
watch(searchQuery, (val) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters({ search: val });
    }, 350);
});

const switchTab = (tab) => {
    activeTab.value = tab;
    if (window.innerWidth < 768) showSidebar.value = false;
    applyFilters({ tab });
};

const resetTransactionFilter = () => {
    selectedMonth.value = '';
    selectedTxStatus.value = 'all';
    applyFilters({ month: '', tx_status: 'all' });
};

const editingUser = ref(null);
const editForm = useForm({ role: '' });

const startEdit = (userObj) => {
    editingUser.value = userObj.id;
    editForm.role = userObj.role;
};

const cancelEdit = () => {
    editingUser.value = null;
    editForm.reset();
};

const submitEditRole = (userObj) => {
    editForm.patch(route('admin.users.updateRole', userObj.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
};

const isAddModalOpen = ref(false);
const confirmDeleteModal = ref({ show: false, user: null });
const confirmBanModal = ref({ show: false, user: null });
const addForm = useForm({ name: '', email: '', password: '', role: 'free' });

const promptDelete = (userObj) => {
    confirmDeleteModal.value = { show: true, user: userObj };
};

const executeDelete = () => {
    const userId = confirmDeleteModal.value.user.id;
    router.delete(route('admin.users.destroy', userId), {
        preserveScroll: true,
        onFinish: () => {
            confirmDeleteModal.value = { show: false, user: null };
        },
    });
};

const promptBan = (userObj) => {
    confirmBanModal.value = { show: true, user: userObj };
};

const executeBan = () => {
    const userId = confirmBanModal.value.user.id;
    router.patch(route('admin.users.toggleBan', userId), {}, {
        preserveScroll: true,
        onFinish: () => {
            confirmBanModal.value = { show: false, user: null };
        },
    });
};

const submitNewUser = () => {
    addForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isAddModalOpen.value = false;
            addForm.reset();
        },
    });
};

const txBadgeClass = (status) => {
    if (status === 'paid') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (status === 'pending') return 'bg-amber-50 text-amber-700 border-amber-200';
    if (status === 'expired') return 'bg-slate-100 text-slate-600 border-slate-200';
    return 'bg-red-50 text-red-700 border-red-200';
};

const txStatusLabel = (status) => {
    if (status === 'paid') return 'Sukses';
    if (status === 'pending') return 'Pending';
    if (status === 'expired') return 'Kedaluwarsa';
    return 'Gagal';
};
</script>

<template>
    <Head title="Panel Superadmin - GuBah" />

    <div class="h-screen bg-slate-50 flex w-full relative overflow-hidden font-sans text-slate-900">

        <!-- Backdrop Mobile -->
        <div
            v-if="showSidebar"
            class="md:hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40"
            @click="showSidebar = false"
        ></div>

        <!-- SIDEBAR (Mobile: Overlay, Desktop: Push Layout) -->
        <aside
            :class="[
                'fixed md:relative inset-y-0 left-0 z-50 w-[270px] bg-white h-full flex flex-col border-r border-slate-200 transition-all duration-300 ease-in-out shrink-0',
                showSidebar ? 'translate-x-0 md:ml-0' : '-translate-x-full md:-ml-[270px]',
            ]"
        >
            <div class="p-4 border-b border-slate-200 flex items-center justify-between h-[69px]">
                <div class="flex items-center gap-2.5">
                    <img src="/images/Logo with Text.png" alt="GuBah" class="h-6 object-contain">
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-red-50 text-red-600 border border-red-100">Admin</span>
                </div>
                <button @click="showSidebar = false" class="md:hidden text-slate-500 hover:text-slate-700 p-1">
                    <X class="w-5 h-5" />
                </button>
            </div>

            <nav class="p-4 space-y-1.5 flex-1">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Menu Utama</p>

                <button
                    @click="switchTab('users')"
                    :class="[
                        'w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition',
                        activeTab === 'users'
                            ? 'bg-[#35419C] text-white'
                            : 'text-slate-600 hover:bg-slate-100',
                    ]"
                >
                    <Users class="w-4 h-4 shrink-0" />
                    <span>Data Pengguna</span>
                </button>

                <button
                    @click="switchTab('transactions')"
                    :class="[
                        'w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition',
                        activeTab === 'transactions'
                            ? 'bg-[#35419C] text-white'
                            : 'text-slate-600 hover:bg-slate-100',
                    ]"
                >
                    <Receipt class="w-4 h-4 shrink-0" />
                    <span>Log Transaksi</span>
                </button>

                <div class="pt-4 mt-4 border-t border-slate-100 space-y-2">
                    <button
                        @click="isAddModalOpen = true; if (window.innerWidth < 768) showSidebar = false"
                        class="w-full py-2.5 px-3.5 bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold rounded-xl flex items-center justify-center gap-2 transition"
                    >
                        <UserPlus class="w-4 h-4" />
                        <span>Tambah Akun</span>
                    </button>

                    <Link
                        :href="route('dashboard')"
                        class="w-full py-2.5 px-3.5 bg-slate-50 hover:bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl flex items-center justify-center gap-2 border border-slate-200 transition"
                    >
                        <MessageSquare class="w-4 h-4 text-slate-500" />
                        <span>Kembali ke Chat</span>
                    </Link>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5 overflow-hidden">
                    <div class="w-8 h-8 bg-[#35419C] text-white rounded-full flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                        <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                        <span v-else>{{ user.name.charAt(0) }}</span>
                    </div>
                    <div class="truncate">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ user.name }}</p>
                        <p class="text-[10px] font-semibold text-red-600 uppercase">Superadmin</p>
                    </div>
                </div>
                <Link :href="route('settings', { from: 'admin' })" class="p-2 text-slate-400 hover:text-[#35419C] rounded-lg transition">
                    <Settings class="w-4 h-4" />
                </Link>
            </div>
        </aside>

        <!-- AREA KONTEN KANAN (FULL WIDTH DI DESKTOP) -->
        <div class="flex-1 flex flex-col min-w-0 h-screen relative">

            <header class="bg-white border-b border-slate-200 px-4 md:px-8 h-[69px] sticky top-0 z-30 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <button @click="showSidebar = !showSidebar" class="p-1.5 text-slate-500 hover:bg-slate-100 rounded-lg transition">
                        <Menu class="w-6 h-6" />
                    </button>
                    <div>
                        <h1 class="text-base md:text-lg font-extrabold text-[#35419C] leading-tight">
                            {{ activeTab === 'users' ? 'Kelola Data Pengguna' : 'Log Transaksi Berlangganan' }}
                        </h1>
                        <p class="hidden sm:block text-xs text-slate-500">
                            {{ activeTab === 'users' ? 'Pantau akun UMKM, kelola role, dan tindakan pemblokiran' : 'Riwayat pembayaran Payment Gateway (Read-Only)' }}
                        </p>
                    </div>
                </div>

                <button
                    @click="showProfileModal = true"
                    class="w-9 h-9 bg-[#35419C] rounded-full flex items-center justify-center text-white font-bold overflow-hidden border border-slate-200"
                >
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </button>
            </header>

            <main class="flex-1 overflow-y-auto p-4 md:p-8 custom-scrollbar">
                <div class="w-full max-w-7xl mx-auto space-y-6">

                    <!-- METRIK STATISTIK (2 Kolom Mobile, 4 Kolom Desktop) -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-5">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 md:p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengguna</span>
                                <Users class="w-5 h-5 text-[#35419C]" />
                            </div>
                            <p class="text-2xl font-extrabold text-slate-900">{{ formatNumber(stats.total) }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ stats.banned }} akun diblokir</p>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200 p-4 md:p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Pro Aktif</span>
                                <Crown class="w-5 h-5 text-orange-500" />
                            </div>
                            <p class="text-2xl font-extrabold text-slate-900">{{ formatNumber(stats.premium) }}</p>
                            <p class="text-xs text-slate-500 mt-1">Langganan bulanan</p>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200 p-4 md:p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pendapatan</span>
                                <Banknote class="w-5 h-5 text-emerald-600" />
                            </div>
                            <p class="text-xl md:text-2xl font-extrabold text-slate-900 truncate">{{ formatRupiah(stats.revenue) }}</p>
                            <p class="text-xs text-slate-500 mt-1">Dari transaksi lunas</p>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200 p-4 md:p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Beban API LLM</span>
                                <Cpu class="w-5 h-5 text-slate-600" />
                            </div>
                            <p class="text-2xl font-extrabold text-slate-900">{{ formatNumber(stats.ai_requests_total) }} <span class="text-xs font-semibold text-slate-400">req</span></p>
                            <p class="text-xs text-slate-500 mt-1">Hari ini: {{ stats.ai_requests_today }} · ~{{ formatNumber(stats.estimated_tokens) }} token</p>
                        </div>
                    </div>

                    <!-- TAB 1: DATA PENGGUNA (UC-10) -->
                    <section v-if="activeTab === 'users'" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="p-4 md:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h2 class="font-extrabold text-slate-900 text-base">Daftar Akun Pengguna</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ users.from || 0 }}–{{ users.to || 0 }} dari {{ users.total }} akun</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1 sm:w-64">
                                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        placeholder="Cari nama atau email..."
                                        class="w-full text-sm py-2 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C]"
                                    >
                                </div>
                                <button
                                    @click="isAddModalOpen = true"
                                    class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 bg-[#35419C] hover:bg-[#283280] text-white text-sm font-semibold rounded-xl transition shrink-0"
                                >
                                    <UserPlus class="w-4 h-4" />
                                    <span>Tambah</span>
                                </button>
                            </div>
                        </div>

                        <!-- Tampilan Mobile (List Kartu) -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <div v-if="users.data.length === 0" class="p-8 text-center text-sm text-slate-400">
                                Tidak ada pengguna yang cocok dengan pencarian.
                            </div>
                            <div v-for="userObj in users.data" :key="userObj.id" class="p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-3 overflow-hidden">
                                        <div class="h-10 w-10 rounded-full bg-[#35419C] text-white flex items-center justify-center font-bold text-sm shrink-0 overflow-hidden">
                                            <img v-if="userObj.avatar" :src="`/storage/${userObj.avatar}`" class="h-full w-full object-cover">
                                            <span v-else>{{ userObj.name.charAt(0) }}</span>
                                        </div>
                                        <div class="truncate">
                                            <p class="text-sm font-bold text-slate-800 truncate">{{ userObj.name }}</p>
                                            <p class="text-xs text-slate-500 truncate">{{ userObj.email }}</p>
                                        </div>
                                    </div>
                                    <span
                                        v-if="userObj.status === 'banned'"
                                        class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-md bg-red-50 text-red-600 border border-red-200 shrink-0"
                                    >Diblokir</span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span v-if="userObj.role === 'admin'" class="px-2.5 py-1 text-[10px] font-bold uppercase text-purple-700 bg-purple-100 rounded-lg">Admin</span>
                                        <span v-else-if="userObj.role === 'premium'" class="px-2.5 py-1 text-[10px] font-bold uppercase text-orange-600 bg-orange-100 rounded-lg">PRO</span>
                                        <span v-else class="px-2.5 py-1 text-[10px] font-bold uppercase text-slate-600 bg-slate-100 rounded-lg">FREE</span>
                                    </div>

                                    <div v-if="userObj.role !== 'admin'" class="flex items-center gap-1">
                                        <template v-if="editingUser !== userObj.id">
                                            <button @click="startEdit(userObj)" class="p-1.5 text-slate-500 hover:text-[#35419C]" title="Ubah Role">
                                                <Edit class="w-4 h-4" />
                                            </button>
                                            <button
                                                @click="promptBan(userObj)"
                                                :class="['p-1.5', userObj.status === 'banned' ? 'text-emerald-600' : 'text-amber-600']"
                                                :title="userObj.status === 'banned' ? 'Buka Blokir' : 'Blokir Akun'"
                                            >
                                                <ShieldCheck v-if="userObj.status === 'banned'" class="w-4 h-4" />
                                                <Ban v-else class="w-4 h-4" />
                                            </button>
                                            <button @click="promptDelete(userObj)" class="p-1.5 text-slate-500 hover:text-red-600" title="Hapus Akun">
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </template>
                                        <template v-else>
                                            <select v-model="editForm.role" class="text-xs border-slate-200 rounded-lg py-1 pl-2 pr-7">
                                                <option value="free">Free</option>
                                                <option value="premium">PRO</option>
                                                <option value="admin">Admin</option>
                                            </select>
                                            <button @click="submitEditRole(userObj)" class="p-1.5 text-emerald-600"><Check class="w-4 h-4" /></button>
                                            <button @click="cancelEdit" class="p-1.5 text-slate-500"><X class="w-4 h-4" /></button>
                                        </template>
                                    </div>
                                    <span v-else class="text-[11px] text-slate-400 italic">Dilindungi</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tampilan Desktop (Tabel Penuh) -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="py-3.5 px-6">Pengguna</th>
                                        <th class="py-3.5 px-4">Role</th>
                                        <th class="py-3.5 px-4">Status</th>
                                        <th class="py-3.5 px-4">Masa Aktif Pro</th>
                                        <th class="py-3.5 px-6 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <tr v-if="users.data.length === 0">
                                        <td colspan="5" class="py-10 text-center text-slate-400">Tidak ada pengguna yang cocok dengan pencarian.</td>
                                    </tr>
                                    <tr v-for="userObj in users.data" :key="userObj.id" class="hover:bg-slate-50/80 transition">
                                        <td class="py-3.5 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="h-9 w-9 rounded-full bg-[#35419C] text-white flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                                    <img v-if="userObj.avatar" :src="`/storage/${userObj.avatar}`" class="h-full w-full object-cover">
                                                    <span v-else>{{ userObj.name.charAt(0) }}</span>
                                                </div>
                                                <div>
                                                    <p class="font-bold text-slate-800">{{ userObj.name }}</p>
                                                    <p class="text-xs text-slate-500">{{ userObj.email }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <template v-if="editingUser === userObj.id">
                                                <select v-model="editForm.role" class="text-xs border-slate-300 rounded-lg py-1.5 pl-2.5 pr-7 focus:ring-[#35419C] focus:border-[#35419C]">
                                                    <option value="free">Free</option>
                                                    <option value="premium">PRO</option>
                                                    <option value="admin">Admin</option>
                                                </select>
                                            </template>
                                            <template v-else>
                                                <span v-if="userObj.role === 'admin'" class="px-2.5 py-1 text-[11px] font-bold uppercase text-purple-700 bg-purple-100 rounded-lg">Admin</span>
                                                <span v-else-if="userObj.role === 'premium'" class="px-2.5 py-1 text-[11px] font-bold uppercase text-orange-600 bg-orange-100 rounded-lg">PRO</span>
                                                <span v-else class="px-2.5 py-1 text-[11px] font-bold uppercase text-slate-600 bg-slate-100 rounded-lg">FREE</span>
                                            </template>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span
                                                v-if="userObj.status === 'banned'"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg bg-red-50 text-red-700 border border-red-200"
                                            >
                                                <Ban class="w-3 h-3" /> Diblokir
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200"
                                            >
                                                Aktif
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-slate-600">
                                            {{ userObj.role === 'premium' ? formatDate(userObj.premium_until) : '-' }}
                                        </td>
                                        <td class="py-3.5 px-6 text-right">
                                            <div v-if="userObj.role !== 'admin'" class="inline-flex items-center gap-1">
                                                <template v-if="editingUser !== userObj.id">
                                                    <button
                                                        @click="startEdit(userObj)"
                                                        class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-[#35419C] hover:bg-indigo-50 rounded-lg transition"
                                                    >
                                                        Ubah Role
                                                    </button>
                                                    <button
                                                        @click="promptBan(userObj)"
                                                        :class="[
                                                            'px-2.5 py-1.5 text-xs font-semibold rounded-lg transition',
                                                            userObj.status === 'banned'
                                                                ? 'text-emerald-700 hover:bg-emerald-50'
                                                                : 'text-amber-700 hover:bg-amber-50',
                                                        ]"
                                                    >
                                                        {{ userObj.status === 'banned' ? 'Buka Blokir' : 'Blokir' }}
                                                    </button>
                                                    <button
                                                        @click="promptDelete(userObj)"
                                                        class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                                        title="Hapus Permanen"
                                                    >
                                                        <Trash2 class="w-4 h-4" />
                                                    </button>
                                                </template>
                                                <template v-else>
                                                    <button @click="submitEditRole(userObj)" class="px-2.5 py-1.5 text-xs font-semibold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">Simpan</button>
                                                    <button @click="cancelEdit" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200">Batal</button>
                                                </template>
                                            </div>
                                            <span v-else class="text-xs text-slate-400 italic">Level Superadmin</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Server-Side Pagination Users -->
                        <div v-if="users.links.length > 3" class="px-4 md:px-6 py-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                            <span class="text-xs text-slate-500">Halaman {{ users.current_page }} dari {{ users.last_page }}</span>
                            <div class="flex flex-wrap gap-1">
                                <Link
                                    v-for="(link, idx) in users.links"
                                    :key="idx"
                                    :href="link.url || '#'"
                                    preserve-scroll
                                    preserve-state
                                    :class="[
                                        'px-3 py-1.5 text-xs font-semibold rounded-lg border transition',
                                        link.active
                                            ? 'bg-[#35419C] text-white border-[#35419C]'
                                            : link.url
                                                ? 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                                                : 'bg-slate-100 text-slate-400 border-slate-200 pointer-events-none',
                                    ]"
                                    v-html="link.label"
                                />
                            </div>
                        </div>
                    </section>

                    <!-- TAB 2: LOG TRANSAKSI READ-ONLY (UC-11) -->
                    <section v-else class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="p-4 md:p-6 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="font-extrabold text-slate-900 text-base">Riwayat Transaksi Langganan</h2>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold uppercase bg-slate-100 text-slate-600 rounded border border-slate-200">
                                        <Lock class="w-3 h-3" /> Read-Only
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Total lunas pada filter aktif: <strong class="text-slate-800">{{ formatRupiah(stats.period_revenue) }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative">
                                    <Calendar class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
                                    <input
                                        v-model="selectedMonth"
                                        @change="applyFilters({ month: selectedMonth })"
                                        type="month"
                                        class="text-sm py-2 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C]"
                                    >
                                </div>

                                <select
                                    v-model="selectedTxStatus"
                                    @change="applyFilters({ tx_status: selectedTxStatus })"
                                    class="text-sm py-2 pl-3 pr-8 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C]"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="paid">Sukses</option>
                                    <option value="pending">Pending</option>
                                    <option value="expired">Kedaluwarsa</option>
                                    <option value="failed">Gagal</option>
                                </select>

                                <button
                                    v-if="selectedMonth || selectedTxStatus !== 'all'"
                                    @click="resetTransactionFilter"
                                    class="px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>

                        <!-- State Error Timeout Database (UC-11 2a) -->
                        <div v-if="transactionError" class="p-8 text-center">
                            <div class="max-w-md mx-auto bg-red-50 border border-red-200 text-red-700 rounded-2xl p-5">
                                <AlertTriangle class="w-8 h-8 mx-auto mb-2 text-red-500" />
                                <p class="text-sm font-bold">{{ transactionError }}</p>
                            </div>
                        </div>

                        <template v-else-if="transactions">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <th class="py-3.5 px-6">Order ID</th>
                                            <th class="py-3.5 px-4">Pengguna</th>
                                            <th class="py-3.5 px-4">Nominal</th>
                                            <th class="py-3.5 px-4">Metode</th>
                                            <th class="py-3.5 px-4">Status</th>
                                            <th class="py-3.5 px-6">Waktu</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-sm">
                                        <tr v-if="transactions.data.length === 0">
                                            <td colspan="6" class="py-10 text-center text-slate-400">
                                                Belum ada catatan transaksi pada periode ini.
                                            </td>
                                        </tr>
                                        <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/80 transition">
                                            <td class="py-3.5 px-6 font-mono text-xs font-semibold text-slate-700">{{ tx.order_id }}</td>
                                            <td class="py-3.5 px-4">
                                                <p class="font-semibold text-slate-800">{{ tx.user?.name || 'Pengguna Dihapus' }}</p>
                                                <p class="text-xs text-slate-500">{{ tx.user?.email || '-' }}</p>
                                            </td>
                                            <td class="py-3.5 px-4 font-bold text-slate-900">{{ formatRupiah(tx.nominal) }}</td>
                                            <td class="py-3.5 px-4 text-xs text-slate-600 uppercase">{{ tx.payment_type || '-' }}</td>
                                            <td class="py-3.5 px-4">
                                                <span :class="['px-2.5 py-1 text-[11px] font-bold rounded-lg border', txBadgeClass(tx.status)]">
                                                    {{ txStatusLabel(tx.status) }}
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-6 text-xs text-slate-500">{{ formatDate(tx.paid_at || tx.created_at) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="transactions.links.length > 3" class="px-4 md:px-6 py-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                                <span class="text-xs text-slate-500">Halaman {{ transactions.current_page }} dari {{ transactions.last_page }}</span>
                                <div class="flex flex-wrap gap-1">
                                    <Link
                                        v-for="(link, idx) in transactions.links"
                                        :key="idx"
                                        :href="link.url || '#'"
                                        preserve-scroll
                                        preserve-state
                                        :class="[
                                            'px-3 py-1.5 text-xs font-semibold rounded-lg border transition',
                                            link.active
                                                ? 'bg-[#35419C] text-white border-[#35419C]'
                                                : link.url
                                                    ? 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                                                    : 'bg-slate-100 text-slate-400 border-slate-200 pointer-events-none',
                                        ]"
                                        v-html="link.label"
                                    />
                                </div>
                            </div>
                        </template>
                    </section>

                </div>
            </main>
        </div>

        <!-- TOAST NOTIFICATION -->
        <div v-if="notification.show" class="fixed top-20 right-4 md:right-8 z-[70] max-w-sm">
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

        <!-- MODAL KONFIRMASI BLOKIR / BUKA BLOKIR (UC-10) -->
        <div v-if="confirmBanModal.show" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="confirmBanModal.show = false"></div>
            <div class="relative bg-white rounded-2xl w-full max-w-sm p-6 text-center shadow-xl">
                <div class="w-14 h-14 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <ShieldCheck v-if="confirmBanModal.user?.status === 'banned'" class="w-7 h-7 text-emerald-600" />
                    <Ban v-else class="w-7 h-7" />
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">
                    {{ confirmBanModal.user?.status === 'banned' ? 'Buka Blokir Akun?' : 'Blokir Akun Ini?' }}
                </h3>
                <p class="text-sm text-slate-500 mb-6">
                    <template v-if="confirmBanModal.user?.status === 'banned'">
                        Akun <strong>{{ confirmBanModal.user?.name }}</strong> akan dapat masuk kembali ke GuBah.
                    </template>
                    <template v-else>
                        Akun <strong>{{ confirmBanModal.user?.name }}</strong> akan diblokir dan langsung dikeluarkan dari sistem.
                    </template>
                </p>
                <div class="flex gap-3">
                    <button @click="confirmBanModal.show = false" class="flex-1 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl">Batal</button>
                    <button
                        @click="executeBan"
                        :class="[
                            'flex-1 py-2.5 text-white font-semibold rounded-xl',
                            confirmBanModal.user?.status === 'banned' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700',
                        ]"
                    >
                        Ya, Setuju
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS -->
        <div v-if="confirmDeleteModal.show" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="confirmDeleteModal.show = false"></div>
            <div class="relative bg-white rounded-2xl w-full max-w-sm p-6 text-center shadow-xl">
                <div class="w-14 h-14 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <AlertTriangle class="w-7 h-7" />
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Hapus Akun?</h3>
                <p class="text-sm text-slate-500 mb-6">
                    Apakah Anda yakin ingin menghapus permanen <strong>{{ confirmDeleteModal.user?.name }}</strong>? Data resep mereka akan ikut terhapus.
                </p>
                <div class="flex gap-3">
                    <button @click="confirmDeleteModal.show = false" class="flex-1 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl">Batal</button>
                    <button @click="executeDelete" class="flex-1 py-2.5 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-xl">Ya, Hapus</button>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH AKUN -->
        <div v-if="isAddModalOpen" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="isAddModalOpen = false"></div>
            <div class="relative bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-xl">
                <form @submit.prevent="submitNewUser">
                    <div class="px-6 py-4 flex items-center justify-between border-b border-slate-100">
                        <h3 class="font-extrabold text-slate-900 flex items-center gap-2">
                            <UserPlus class="w-5 h-5 text-[#35419C]" /> Buat Akun Baru
                        </h3>
                        <button type="button" @click="isAddModalOpen = false" class="text-slate-400 hover:text-slate-700"><X class="w-5 h-5" /></button>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <input type="text" v-model="addForm.name" required placeholder="Nama Lengkap / Usaha" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-[#35419C] focus:ring-[#35419C]">
                            <p v-if="addForm.errors.name" class="text-xs text-red-600 mt-1">{{ addForm.errors.name }}</p>
                        </div>
                        <div>
                            <input type="email" v-model="addForm.email" required placeholder="Alamat Email" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-[#35419C] focus:ring-[#35419C]">
                            <p v-if="addForm.errors.email" class="text-xs text-red-600 mt-1">{{ addForm.errors.email }}</p>
                        </div>
                        <div>
                            <input type="password" v-model="addForm.password" required placeholder="Sandi Sementara (min. 8 karakter)" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-[#35419C] focus:ring-[#35419C]">
                            <p v-if="addForm.errors.password" class="text-xs text-red-600 mt-1">{{ addForm.errors.password }}</p>
                        </div>
                        <div>
                            <select v-model="addForm.role" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-[#35419C] focus:ring-[#35419C]">
                                <option value="free">Free</option>
                                <option value="premium">PRO</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="isAddModalOpen = false" class="px-4 py-2.5 text-sm font-semibold text-slate-600 rounded-xl hover:bg-slate-200">Batal</button>
                        <button type="submit" :disabled="addForm.processing" class="px-5 py-2.5 bg-[#35419C] hover:bg-[#283280] text-white text-sm font-semibold rounded-xl disabled:opacity-50">
                            {{ addForm.processing ? 'Menyimpan...' : 'Simpan Akun' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL PROFIL OVERLAY -->
        <div v-if="showProfileModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProfileModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-2xl p-6 text-center shadow-xl">
                <button @click="showProfileModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600"><X class="w-5 h-5" /></button>
                <div class="mx-auto w-20 h-20 bg-[#35419C] text-white rounded-full flex justify-center items-center text-3xl font-extrabold mb-4 border-4 border-white shadow overflow-hidden">
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </div>
                <h3 class="text-lg font-bold text-slate-900">{{ user.name }}</h3>
                <p class="text-sm text-slate-500 font-medium mb-2">{{ user.email }}</p>
                <div class="flex justify-center mb-5">
                    <span class="bg-red-50 text-red-600 border border-red-100 text-xs font-bold px-3 py-1 rounded-full inline-flex items-center gap-1">
                        <Crown class="w-3.5 h-3.5" /> SUPERADMIN
                    </span>
                </div>
                <Link :href="route('settings', { from: 'admin' })" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl flex items-center justify-center gap-2 transition">
                    <Settings class="w-4 h-4" /> Buka Pengaturan
                </Link>
            </div>
        </div>

    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
</style>