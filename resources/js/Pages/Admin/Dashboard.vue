<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, usePage, Link, router } from '@inertiajs/vue3';
import { Users, Crown, Banknote, Edit, Check, X, Trash2, UserPlus, Menu, Search, Settings, MessageSquare, AlertTriangle, CheckCircle2, XCircle } from 'lucide-vue-next';

const props = defineProps({
    users: { type: Array, required: true },
    stats: { type: Object, required: true }
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const formatRupiah = (angka) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka);
};

// State UI Utama
const showSidebar = ref(false);
const showProfileModal = ref(false);
const searchQuery = ref('');

// Computed: Filter & Urutkan
const filteredUsers = computed(() => {
    let result = props.users.slice();
    if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase();
        result = result.filter(u => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
    }
    return result.sort((a, b) => a.name.localeCompare(b.name));
});

// State & Fungsi Edit Role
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
            showNotification('success', 'Hak akses berhasil diperbarui!');
        }
    });
};

// State untuk Notifikasi & Modal
const notification = ref({ show: false, type: '', message: '' });
const isAddModalOpen = ref(false);
const confirmDeleteModal = ref({ show: false, user: null });
const addForm = useForm({ name: '', email: '', password: '', role: 'free' });

// Fungsi Menampilkan Notifikasi (Sukses/Gagal)
const showNotification = (type, message) => {
    notification.value = { show: true, type, message };
    setTimeout(() => { notification.value.show = false; }, 3000);
};

// ==========================================
// FUNGSI CRUD (HAPUS & TAMBAH)
// ==========================================

const promptDelete = (userObj) => {
    confirmDeleteModal.value = { show: true, user: userObj };
};

const executeDelete = () => {
    const userId = confirmDeleteModal.value.user.id;
    router.delete(route('admin.users.destroy', userId), {
        preserveScroll: true,
        onSuccess: () => {
            confirmDeleteModal.value = { show: false, user: null };
            showNotification('success', 'Akun berhasil dihapus permanen.');
        },
        onError: () => {
            confirmDeleteModal.value = { show: false, user: null };
            showNotification('error', 'Gagal menghapus akun. Silakan coba lagi.');
        }
    });
};

const submitNewUser = () => {
    addForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isAddModalOpen.value = false;
            addForm.reset();
            showNotification('success', 'Akun baru berhasil ditambahkan!');
        },
        onError: () => {
            showNotification('error', 'Gagal membuat akun. Periksa isian form.');
        }
    });
};
</script>

<template>
    <Head title="Admin Dashboard - GuBah" />

    <!-- Container dengan Strict Max-Width agar tidak melebar -->
    <div class="h-screen bg-slate-50 flex flex-col w-full max-w-lg mx-auto relative shadow-2xl overflow-hidden font-sans text-gray-900">
        
        <!-- SIDEBAR BURGER MENU -->
        <div v-if="showSidebar" class="absolute inset-0 z-[60] flex">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showSidebar = false"></div>
            <div class="relative w-[80%] max-w-[300px] bg-slate-50 h-full flex flex-col shadow-2xl animate-in slide-in-from-left duration-300">
                <div class="p-4 bg-white border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-[#35419C] font-extrabold text-lg">Menu Admin</h2>
                    <button @click="showSidebar = false" class="text-slate-500 hover:text-slate-700">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-4 space-y-3">
                    <button @click="isAddModalOpen = true; showSidebar = false" class="w-full bg-[#35419C] hover:bg-[#283280] text-white font-bold py-3 rounded-xl shadow-md flex items-center justify-center">
                        <UserPlus class="w-5 h-5 mr-2" /> Tambah Akun
                    </button>
                    <Link :href="route('dashboard')" class="w-full py-3 bg-white hover:bg-slate-100 text-slate-700 text-sm font-bold rounded-xl flex items-center justify-center border border-slate-200">
                        <MessageSquare class="w-5 h-5 mr-2 text-slate-400" /> Kembali ke Chat
                    </Link>
                </div>
            </div>
        </div>

        <!-- HEADER -->
        <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 z-40 shadow-sm flex items-center justify-between shrink-0">
            <div class="flex items-center">
                <button @click="showSidebar = true" class="mr-3 p-1.5 text-slate-500 hover:bg-slate-100 rounded-lg">
                    <Menu class="w-6 h-6" />
                </button>
                <img src="/images/Logo with Text.png" alt="GuBah" class="h-6 object-contain">
            </div>
            <button @click="showProfileModal = true" class="w-9 h-9 bg-[#35419C] rounded-full flex items-center justify-center text-white font-bold shadow-sm overflow-hidden">
                <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                <span v-else>{{ user.name.charAt(0) }}</span>
            </button>
        </header>

        <!-- KONTEN UTAMA -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 custom-scrollbar pb-24 relative z-10">
            
            <div class="mb-5 text-center">
                <h2 class="text-xl font-extrabold text-[#35419C]">Panel Superadmin</h2>
                <p class="text-xs text-slate-500 mt-1 font-medium">Kelola pengguna dan hak akses</p>
            </div>

            <!-- Widget Statistik -->
            <div class="flex flex-col space-y-3 mb-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex flex-col items-center">
                    <Users class="w-5 h-5 text-blue-500 mb-2" />
                    <span class="text-xl font-extrabold text-slate-800 leading-none mb-1">{{ stats.total }}</span>
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">TOTAL PENGGUNA</span>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex flex-col items-center">
                    <Crown class="w-5 h-5 text-slate-700 mb-2" />
                    <span class="text-xl font-extrabold text-slate-800 leading-none mb-1">{{ stats.premium }}</span>
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">AKUN PRO</span>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex flex-col items-center">
                    <Banknote class="w-5 h-5 text-slate-700 mb-2" />
                    <span class="text-[15px] font-extrabold text-slate-800 leading-none mb-1 mt-0.5">{{ formatRupiah(stats.revenue).replace('Rp', '') }}</span>
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">EST. PENDAPATAN (RP)</span>
                </div>
            </div>

            <!-- Daftar Akun -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5">
                <div class="flex justify-between items-center mb-4 pb-2 border-b border-slate-100">
                    <h3 class="font-extrabold text-slate-800 text-[15px]">Daftar Akun</h3>
                    <div class="relative w-32 sm:w-40">
                        <input v-model="searchQuery" type="text" placeholder="Cari..." class="w-full text-xs py-1.5 pl-7 pr-2 bg-slate-100 border-transparent rounded-lg focus:ring-[#35419C]">
                        <Search class="w-3.5 h-3.5 absolute left-2 top-2 text-slate-400" />
                    </div>
                </div>
                
                <div class="flex flex-col space-y-1">
                    <div v-for="userObj in filteredUsers" :key="userObj.id" class="flex items-center justify-between py-2 -mx-2 px-2 rounded-xl hover:bg-slate-50">
                        
                        <div class="flex items-center space-x-3 overflow-hidden">
                            <div class="shrink-0">
                                <img v-if="userObj.avatar" :src="`/storage/${userObj.avatar}`" class="h-10 w-10 rounded-full object-cover">
                                <div v-else class="h-10 w-10 rounded-full bg-[#35419C] text-white flex items-center justify-center font-bold text-sm">
                                    {{ userObj.name.charAt(0) }}
                                </div>
                            </div>
                            <div class="flex flex-col truncate">
                                <span class="text-[13px] font-bold text-slate-800 truncate">{{ userObj.name }}</span>
                                <span class="text-[11px] text-slate-500 font-medium truncate">{{ userObj.email }}</span>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2 shrink-0 ml-2">
                            <template v-if="editingUser !== userObj.id">
                                <span v-if="userObj.role === 'admin'" class="px-2.5 py-1 text-[10px] font-bold uppercase text-purple-700 bg-purple-100 rounded-lg">Admin</span>
                                <span v-else-if="userObj.role === 'premium'" class="px-2.5 py-1 text-[10px] font-bold uppercase text-orange-600 bg-orange-100 rounded-lg">PRO</span>
                                <span v-else class="px-2.5 py-1 text-[10px] font-bold uppercase text-slate-500 bg-slate-100 rounded-lg">FREE</span>

                                <div class="flex items-center" v-if="userObj.id !== user.id">
                                    <button @click="startEdit(userObj)" class="p-1.5 text-slate-400 hover:text-[#35419C]"><Edit class="w-4 h-4" /></button>
                                    <button @click="promptDelete(userObj)" class="p-1.5 text-slate-400 hover:text-red-500"><Trash2 class="w-4 h-4" /></button>
                                </div>
                            </template>

                            <template v-else>
                                <select v-model="editForm.role" class="text-[11px] border-slate-200 rounded-lg h-8 py-0 pl-2 pr-6">
                                    <option value="free">Free</option>
                                    <option value="premium">PRO</option>
                                    <option value="admin">Admin</option>
                                </select>
                                <button @click="submitEditRole(userObj)" class="p-1.5 text-green-600"><Check class="w-4 h-4" /></button>
                                <button @click="cancelEdit" class="p-1.5 text-slate-500"><X class="w-4 h-4" /></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- TOAST NOTIFICATION (Sukses / Gagal) -->
        <div v-if="notification.show" class="absolute top-20 left-1/2 -translate-x-1/2 z-50 animate-in slide-in-from-top-4 duration-300">
            <div :class="['px-4 py-3 rounded-2xl shadow-lg border flex items-center', notification.type === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800']">
                <CheckCircle2 v-if="notification.type === 'success'" class="w-5 h-5 mr-2" />
                <XCircle v-else class="w-5 h-5 mr-2" />
                <span class="text-sm font-bold">{{ notification.message }}</span>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS -->
        <div v-if="confirmDeleteModal.show" class="absolute inset-0 z-50 flex items-center justify-center p-4">
             <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="confirmDeleteModal.show = false"></div>
             <div class="relative bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl animate-in zoom-in">
                 <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                     <AlertTriangle class="w-8 h-8" />
                 </div>
                 <h3 class="text-lg font-bold text-slate-900 mb-2">Hapus Akun?</h3>
                 <p class="text-sm text-slate-500 mb-6 px-2">Apakah Anda yakin ingin menghapus akun <strong>{{ confirmDeleteModal.user?.name }}</strong>? Data resep mereka akan ikut terhapus.</p>
                 <div class="flex space-x-3">
                     <button @click="confirmDeleteModal.show = false" class="flex-1 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl">Batal</button>
                     <button @click="executeDelete" class="flex-1 py-3 bg-red-500 hover:bg-red-600 text-white font-bold rounded-xl shadow-md">Ya, Hapus</button>
                 </div>
             </div>
        </div>

        <!-- MODAL TAMBAH AKUN -->
        <div v-if="isAddModalOpen" class="absolute inset-0 z-50 flex items-center justify-center p-4">
             <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="isAddModalOpen = false"></div>
             <div class="relative bg-white rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl animate-in zoom-in">
                <form @submit.prevent="submitNewUser">
                    <div class="px-6 py-4 flex items-center justify-between border-b border-slate-100">
                        <h3 class="font-extrabold text-slate-900 flex items-center"><UserPlus class="w-5 h-5 mr-2 text-[#35419C]" /> Buat Akun</h3>
                        <button type="button" @click="isAddModalOpen = false" class="text-slate-400 hover:text-slate-700"><X class="w-5 h-5" /></button>
                    </div>
                    <div class="p-6 space-y-4">
                        <input type="text" v-model="addForm.name" required placeholder="Nama Lengkap" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C]">
                        <input type="email" v-model="addForm.email" required placeholder="Alamat Email" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C]">
                        <input type="password" v-model="addForm.password" required placeholder="Sandi Sementara" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C]">
                        <select v-model="addForm.role" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:border-[#35419C] text-sm">
                            <option value="free">Free</option><option value="premium">PRO</option><option value="admin">Admin</option>
                        </select>
                        <p v-if="addForm.errors.email" class="text-xs text-red-500 font-bold">{{ addForm.errors.email }}</p>
                    </div>
                    <div class="p-4 bg-slate-50 border-t border-slate-100">
                        <button type="submit" :disabled="addForm.processing" class="w-full py-3 bg-[#35419C] text-white font-bold rounded-xl shadow-md">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL PROFIL OVERLAY -->
        <div v-if="showProfileModal" class="absolute inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showProfileModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-[24px] p-6 text-center shadow-2xl animate-in zoom-in">
                <button @click="showProfileModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600"><X class="w-5 h-5"/></button>
                <div class="mx-auto w-20 h-20 bg-[#35419C] text-white rounded-full flex justify-center items-center text-3xl font-extrabold mb-4 border-4 border-white shadow-lg overflow-hidden">
                    <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                    <span v-else>{{ user.name.charAt(0) }}</span>
                </div>
                <h3 class="text-lg font-bold text-slate-900">{{ user.name }}</h3>
                <p class="text-sm text-slate-500 font-medium mb-1">{{ user.email }}</p>
                <div class="flex justify-center mt-2 mb-5">
                    <span class="bg-red-100 text-red-600 text-xs font-bold px-3 py-1 rounded-full"><Crown class="w-3 h-3 mr-1 inline"/> SUPERADMIN</span>
                </div>
                <Link :href="route('settings', { from: 'admin' })" class="w-full py-3 bg-slate-100 text-slate-700 text-sm font-bold rounded-xl flex items-center justify-center">
                    <Settings class="w-4 h-4 mr-2" /> Buka Pengaturan
                </Link>
            </div>
        </div>

    </div>
</template>

<style scoped>
/* Pastikan scrollbar tidak merusak layout */
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
</style>