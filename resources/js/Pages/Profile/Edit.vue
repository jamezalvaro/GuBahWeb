<script setup>
import { ref, nextTick, computed } from 'vue'; 
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { ArrowLeft, LogOut, Save, User, Edit3, Camera, Lock } from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
const nameInput = ref(null);
const emailInput = ref(null);
const avatarUpload = ref(null);

// Logika Pintar: Mengecek apakah datang dari Admin Dashboard (untuk tombol kembali)
const isFromAdmin = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('from') === 'admin';

// State UI
const isEditingName = ref(false);
const emailUnlocked = ref(false);
const showPasswordModal = ref(false);
const passwordForVerify = ref('');
const verifyAction = ref(''); // 'email' atau 'password'
const verifyError = ref('');

const form = useForm({ name: user.value.name });

// Helper: Sensor Email
const obscuredEmail = computed(() => {
    if (emailUnlocked.value) return user.value.email;
    const split = user.value.email.split('@');
    return split[0].charAt(0) + '****@' + split[1];
});

// Aksi Edit & Upload
const editName = async () => {
    isEditingName.value = true;
    await nextTick();
    nameInput.value.focus(); // Kursor berkedip siap ketik
};

const triggerAvatarUpload = () => avatarUpload.value.click();

const uploadAvatar = (event) => {
    const file = event.target.files[0];
    if (!file) return;
    const avatarForm = useForm({ avatar: file });
    avatarForm.post(route('settings.avatar'), {
        preserveScroll: true,
        onSuccess: () => alert('Foto profil diperbarui!')
    });
};

// Logika Modal Verifikasi
const openVerifyModal = (action) => {
    verifyAction.value = action;
    passwordForVerify.value = '';
    verifyError.value = '';
    showPasswordModal.value = true;
};

const submitVerify = async () => {
    try {
        const response = await window.axios.post(route('settings.verify_password'), { password: passwordForVerify.value });
        showPasswordModal.value = false;
        
        if (verifyAction.value === 'email') {
            emailUnlocked.value = true;
        } else if (verifyAction.value === 'password') {
            router.get(route('settings.change_password'));
        }
    } catch (error) {
        verifyError.value = error.response?.data?.error || 'Terjadi kesalahan.';
    }
};

const updateName = () => {
    form.post(route('settings.update_name'), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingName.value = false;
            alert('Nama berhasil disimpan!');
        }
    });
};
</script>

<template>
    <Head title="Pengaturan - GuBah" />
    <div class="min-h-screen bg-slate-50 flex flex-col max-w-lg mx-auto relative shadow-xl">
        <header class="bg-white border-b border-slate-200 px-4 py-4 sticky top-0 z-30 flex items-center">
            <!-- Tombol Kembali Pintar -->
            <Link :href="isFromAdmin ? route('admin.dashboard') : route('dashboard')" class="p-2 mr-2 text-slate-500 hover:text-[#35419C] bg-slate-100 rounded-full">
                <ArrowLeft class="w-5 h-5" />
            </Link>
            <h1 class="text-xl font-extrabold text-[#35419C]">Pengaturan Akun</h1>
        </header>

        <main class="flex-1 p-4 space-y-6">
            
            <!-- AVATAR UPLOAD SECTION -->
            <div class="flex justify-center mt-2 mb-4">
                <div class="relative">
                    <div class="w-24 h-24 bg-[#35419C] text-white rounded-full flex items-center justify-center text-4xl font-extrabold shadow-lg overflow-hidden border-4 border-white">
                        <img v-if="user.avatar" :src="'/storage/' + user.avatar" class="w-full h-full object-cover">
                        <span v-else>{{ user.name.charAt(0) }}</span>
                    </div>
                    <!-- Icon Pensil Kanan Bawah -->
                    <button @click="triggerAvatarUpload" class="absolute bottom-0 right-0 w-8 h-8 bg-orange-500 hover:bg-orange-600 text-white rounded-full flex items-center justify-center border-2 border-white shadow-sm transition">
                        <Camera class="w-4 h-4" />
                    </button>
                    <input type="file" ref="avatarUpload" @change="uploadAvatar" accept="image/*" class="hidden">
                </div>
            </div>

            <!-- FORM PROFIL -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                <form @submit.prevent="updateName" class="space-y-5">
                    
                    <!-- Nama -->
                    <div>
                        <div class="flex justify-between items-end mb-2">
                            <label class="text-xs font-bold text-slate-500 uppercase">Nama Tampilan</label>
                            <button v-if="!isEditingName" type="button" @click="editName" class="text-[#35419C] hover:text-orange-500"><Edit3 class="w-4 h-4" /></button>
                        </div>
                        <input ref="nameInput" v-model="form.name" :readonly="!isEditingName" type="text" :class="['w-full rounded-xl text-sm py-3 px-4 transition', isEditingName ? 'border-slate-300 focus:border-[#35419C] focus:ring-[#35419C] bg-white' : 'border-transparent bg-slate-100 text-slate-600 outline-none']">
                    </div>

                    <!-- Email Terkunci -->
                    <div>
                        <div class="flex justify-between items-end mb-2">
                            <label class="text-xs font-bold text-slate-500 uppercase">Alamat Email</label>
                            <button v-if="!emailUnlocked" type="button" @click="openVerifyModal('email')" class="text-slate-400 hover:text-orange-500 flex items-center text-xs font-bold"><Lock class="w-3 h-3 mr-1"/> Buka</button>
                        </div>
                        <input :value="obscuredEmail" readonly type="text" class="w-full border-transparent bg-slate-100 text-slate-500 rounded-xl text-sm py-3 px-4 outline-none">
                    </div>

                    <button v-if="isEditingName" type="submit" class="w-full bg-[#35419C] text-white font-bold py-3 rounded-xl flex justify-center items-center shadow-md">
                        <Save class="w-4 h-4 mr-2" /> Simpan Nama
                    </button>
                </form>
            </div>

            <!-- MENU KEAMANAN & LOGOUT -->
            <div class="space-y-3">
                <button @click="openVerifyModal('password')" class="w-full bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between hover:border-[#35419C] transition">
                    <div class="flex items-center font-bold text-slate-700"><Lock class="w-5 h-5 mr-3 text-slate-400" /> Ganti Sandi</div>
                    <ArrowLeft class="w-4 h-4 rotate-180 text-slate-300" />
                </button>
                
                <Link :href="route('logout')" method="post" as="button" class="w-full bg-white p-4 rounded-2xl shadow-sm border border-red-100 flex items-center justify-between hover:bg-red-50 transition group">
                    <div class="flex items-center font-bold text-red-600"><LogOut class="w-5 h-5 mr-3" /> Keluar (Logout)</div>
                </Link>
            </div>
        </main>

        <!-- MODAL VERIFIKASI SANDI LAMA -->
        <div v-if="showPasswordModal" class="absolute inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showPasswordModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-[24px] p-6 shadow-2xl animate-in zoom-in duration-200">
                <h3 class="text-lg font-bold text-slate-900 mb-2">Verifikasi Keamanan</h3>
                <p class="text-xs text-slate-500 font-medium mb-4">Masukkan sandi Anda saat ini untuk melanjutkan proses.</p>
                
                <form @submit.prevent="submitVerify">
                    <input v-model="passwordForVerify" type="password" required placeholder="Sandi Anda..." class="w-full border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm py-3 px-4 mb-2">
                    <p v-if="verifyError" class="text-xs text-red-500 font-medium mb-3">{{ verifyError }}</p>
                    
                    <div class="flex space-x-2 mt-4">
                        <button type="button" @click="showPasswordModal = false" class="w-1/2 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl">Batal</button>
                        <button type="submit" class="w-1/2 py-3 bg-[#35419C] text-white font-bold rounded-xl shadow-md">Verifikasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>