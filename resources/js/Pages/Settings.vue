<script setup>
import { ref, nextTick, computed, watch } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    LogOut,
    Save,
    Edit3,
    Camera,
    Lock,
    Crown,
    ShieldCheck,
    CheckCircle2,
    XCircle,
    ChevronRight,
    X,
    Sparkles,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
const nameInput = ref(null);
const avatarUpload = ref(null);

const isFromAdmin = typeof window !== 'undefined'
    && new URLSearchParams(window.location.search).get('from') === 'admin';

const isEditingName = ref(false);
const emailUnlocked = ref(false);
const showPasswordModal = ref(false);
const passwordForVerify = ref('');
const verifyAction = ref('');
const verifyError = ref('');
const isVerifying = ref(false);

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

const nameForm = useForm({
    name: user.value.name,
});

const avatarForm = useForm({
    avatar: null,
});

const obscuredEmail = computed(() => {
    if (emailUnlocked.value) return user.value.email;
    const [localPart, domain] = user.value.email.split('@');
    return `${localPart.charAt(0)}****@${domain}`;
});

const formattedPremiumUntil = computed(() => {
    if (!user.value.premium_until) return null;
    return new Date(user.value.premium_until).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
});

const startEditName = async () => {
    nameForm.name = user.value.name;
    nameForm.clearErrors();
    isEditingName.value = true;
    await nextTick();
    nameInput.value?.focus();
};

const cancelEditName = () => {
    nameForm.name = user.value.name;
    nameForm.clearErrors();
    isEditingName.value = false;
};

const updateName = () => {
    nameForm.post(route('settings.update_name'), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingName.value = false;
            showNotification('success', 'Nama tampilan berhasil diperbarui.');
        },
    });
};

const triggerAvatarUpload = () => {
    avatarUpload.value?.click();
};

const uploadAvatar = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    avatarForm.avatar = file;
    avatarForm.post(route('settings.avatar'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            showNotification('success', 'Foto profil berhasil diperbarui.');
        },
        onError: () => {
            showNotification('error', avatarForm.errors.avatar || 'Gagal mengunggah foto profil.');
        },
        onFinish: () => {
            event.target.value = '';
        },
    });
};

const openVerifyModal = (action) => {
    verifyAction.value = action;
    passwordForVerify.value = '';
    verifyError.value = '';
    showPasswordModal.value = true;
};

const submitVerify = async () => {
    isVerifying.value = true;
    verifyError.value = '';

    try {
        await window.axios.post(route('settings.verify_password'), {
            password: passwordForVerify.value,
        });

        showPasswordModal.value = false;

        if (verifyAction.value === 'email') {
            emailUnlocked.value = true;
        } else if (verifyAction.value === 'password') {
            router.get(route('settings.change_password'));
        }
    } catch (error) {
        verifyError.value = error.response?.data?.error
            || error.response?.data?.message
            || 'Sandi yang Anda masukkan tidak sesuai.';
    } finally {
        isVerifying.value = false;
    }
};
</script>

<template>
    <Head title="Pengaturan Akun - GuBah" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-900">

        <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-5xl mx-auto px-4 md:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Link
                        :href="isFromAdmin ? route('admin.dashboard') : route('dashboard')"
                        class="p-2 text-slate-600 hover:text-[#35419C] bg-slate-100 hover:bg-slate-200/70 rounded-xl transition"
                    >
                        <ArrowLeft class="w-5 h-5" />
                    </Link>
                    <div>
                        <h1 class="text-base md:text-lg font-extrabold text-[#35419C] leading-tight">Pengaturan Akun</h1>
                        <p class="hidden sm:block text-xs text-slate-500">Kelola identitas profil, status langganan, dan keamanan sesi Anda</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="max-w-5xl mx-auto px-4 md:px-8 py-6 md:py-10 pb-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                <!-- KOLOM KIRI: Ringkasan Profil & Status Paket -->
                <aside class="lg:col-span-4 space-y-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center">
                        <div class="relative inline-block mb-4">
                            <div class="w-24 h-24 bg-[#35419C] text-white rounded-full flex items-center justify-center text-3xl font-extrabold overflow-hidden border-4 border-slate-100">
                                <img v-if="user.avatar" :src="'/storage/' + user.avatar" alt="Foto Profil" class="w-full h-full object-cover">
                                <span v-else>{{ user.name.charAt(0) }}</span>
                            </div>

                            <button
                                type="button"
                                @click="triggerAvatarUpload"
                                :disabled="avatarForm.processing"
                                title="Ubah foto profil"
                                class="absolute bottom-0 right-0 w-8 h-8 bg-orange-500 hover:bg-orange-600 text-white rounded-full flex items-center justify-center border-2 border-white transition disabled:opacity-50"
                            >
                                <span v-if="avatarForm.processing" class="animate-spin border-2 border-white border-t-transparent rounded-full w-3.5 h-3.5"></span>
                                <Camera v-else class="w-4 h-4" />
                            </button>

                            <input
                                ref="avatarUpload"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="hidden"
                                @change="uploadAvatar"
                            >
                        </div>

                        <h2 class="text-base font-extrabold text-slate-900 truncate">{{ user.name }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ obscuredEmail }}</p>

                        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col items-center gap-2">
                            <span
                                v-if="user.role === 'admin'"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200"
                            >
                                <ShieldCheck class="w-3.5 h-3.5" /> Superadmin
                            </span>

                            <template v-else-if="user.role === 'premium'">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-600 border border-orange-200">
                                    <Crown class="w-3.5 h-3.5" /> GuBah Pro Aktif
                                </span>
                                <p v-if="formattedPremiumUntil" class="text-[11px] text-slate-500">
                                    Berlaku hingga <strong class="text-slate-700">{{ formattedPremiumUntil }}</strong>
                                </p>
                            </template>

                            <template v-else>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                    Paket Free
                                </span>
                                <Link
                                    :href="route('upgrade')"
                                    class="mt-2 w-full py-2.5 px-4 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold rounded-xl inline-flex items-center justify-center gap-1.5 transition"
                                >
                                    <Sparkles class="w-3.5 h-3.5" /> Upgrade ke GuBah Pro
                                </Link>
                            </template>
                        </div>
                    </div>
                </aside>

                <!-- KOLOM KANAN: Detail Profil & Keamanan -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- Informasi Profil -->
                    <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">Informasi Profil</h3>
                        </div>

                        <form @submit.prevent="updateName" class="p-6 space-y-5">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label for="display-name" class="text-xs font-bold text-slate-500 uppercase">Nama Tampilan / Usaha</label>
                                    <button
                                        v-if="!isEditingName"
                                        type="button"
                                        @click="startEditName"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-[#35419C] hover:text-orange-500 transition"
                                    >
                                        <Edit3 class="w-3.5 h-3.5" /> Ubah
                                    </button>
                                </div>

                                <input
                                    id="display-name"
                                    ref="nameInput"
                                    v-model="nameForm.name"
                                    :readonly="!isEditingName"
                                    type="text"
                                    required
                                    :class="[
                                        'w-full rounded-xl text-sm py-3 px-4 transition',
                                        isEditingName
                                            ? 'border border-slate-300 focus:border-[#35419C] focus:ring-[#35419C] bg-white text-slate-900'
                                            : 'border border-transparent bg-slate-100 text-slate-600 outline-none',
                                    ]"
                                >
                                <p v-if="nameForm.errors.name" class="text-xs text-red-600 font-medium mt-1.5">
                                    {{ nameForm.errors.name }}
                                </p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs font-bold text-slate-500 uppercase">Alamat Email</label>
                                    <button
                                        v-if="!emailUnlocked"
                                        type="button"
                                        @click="openVerifyModal('email')"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-[#35419C] transition"
                                    >
                                        <Lock class="w-3.5 h-3.5" /> Tampilkan
                                    </button>
                                </div>
                                <input
                                    :value="obscuredEmail"
                                    readonly
                                    type="text"
                                    class="w-full border border-transparent bg-slate-100 text-slate-500 rounded-xl text-sm py-3 px-4 outline-none"
                                >
                            </div>

                            <div v-if="isEditingName" class="flex items-center justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    @click="cancelEditName"
                                    class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    :disabled="nameForm.processing"
                                    class="px-5 py-2.5 bg-[#35419C] hover:bg-[#283280] text-white text-sm font-semibold rounded-xl inline-flex items-center gap-2 transition disabled:opacity-50"
                                >
                                    <Save class="w-4 h-4" />
                                    <span>{{ nameForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                                </button>
                            </div>
                        </form>
                    </section>

                    <!-- Keamanan & Sesi -->
                    <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">Keamanan & Sesi</h3>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <button
                                type="button"
                                @click="openVerifyModal('password')"
                                class="w-full px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition text-left"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-[#35419C] flex items-center justify-center shrink-0">
                                        <Lock class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-slate-800">Ganti Kata Sandi</p>
                                        <p class="text-xs text-slate-500">Perbarui kata sandi secara berkala untuk menjaga keamanan akun</p>
                                    </div>
                                </div>
                                <ChevronRight class="w-4 h-4 text-slate-400 shrink-0" />
                            </button>

                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="w-full px-6 py-4 flex items-center justify-between hover:bg-red-50/70 transition text-left"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                                        <LogOut class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-red-600">Keluar (Logout)</p>
                                        <p class="text-xs text-slate-500">Akhiri sesi aktif pada perangkat ini dengan aman</p>
                                    </div>
                                </div>
                                <ChevronRight class="w-4 h-4 text-red-300 shrink-0" />
                            </Link>
                        </div>
                    </section>
                </div>

            </div>
        </main>

        <!-- Toast Notifikasi -->
        <div v-if="notification.show" class="fixed top-20 right-4 md:right-8 z-50 max-w-sm">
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

        <!-- Modal Verifikasi Sandi -->
        <div v-if="showPasswordModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showPasswordModal = false"></div>
            <div class="relative bg-white w-full max-w-sm rounded-2xl p-6 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-base font-extrabold text-slate-900">Verifikasi Keamanan</h3>
                    <button type="button" @click="showPasswordModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <p class="text-xs text-slate-500 mb-4">Masukkan kata sandi Anda saat ini untuk melanjutkan.</p>

                <form @submit.prevent="submitVerify" class="space-y-4">
                    <div>
                        <input
                            v-model="passwordForVerify"
                            type="password"
                            required
                            autofocus
                            placeholder="Kata sandi saat ini"
                            class="w-full border border-slate-200 rounded-xl focus:border-[#35419C] focus:ring-[#35419C] text-sm py-2.5 px-3.5"
                        >
                        <p v-if="verifyError" class="text-xs text-red-600 font-medium mt-1.5">{{ verifyError }}</p>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="showPasswordModal = false"
                            class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="isVerifying"
                            class="flex-1 py-2.5 bg-[#35419C] hover:bg-[#283280] text-white text-sm font-semibold rounded-xl transition disabled:opacity-50"
                        >
                            {{ isVerifying ? 'Memeriksa...' : 'Verifikasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</template>