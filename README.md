# GuBah: Platform SaaS Inovasi F&B & Kalkulator HPP

GuBah adalah platform *Software as a Service* (SaaS) yang membantu pengusaha makanan dan minuman (F&B) meracik resep inovatif berbasis AI, menghitung Harga Pokok Penjualan (HPP) secara presisi, dan mencetak cetak biru (*blueprint*) bisnis siap pakai. 

Dokumentasi ini mencakup tinjauan arsitektur sistem, panduan instalasi lokal untuk pengembang, dan panduan penggunaan fitur utama.

---

## 1. Arsitektur & Teknologi (Tinjauan Sistem)

GuBah dibangun menggunakan arsitektur *Monolithic* modern dengan pemisahan visual dan logika melalui pendekatan *Single Page Application* (SPA).

**Tumpukan Teknologi (*Tech Stack*):**
*   **Frontend:** Vue.js 3 (Composition API), Tailwind CSS, Lucide Icons.
*   **Backend:** Laravel 11.
*   **Penghubung (Bridge):** Inertia.js (Menghilangkan kebutuhan *REST API endpoint* manual untuk UI internal).
*   **Database:** PostgreSQL.
*   **Integrasi Pihak Ketiga:**
    *   **Google Gemini AI:** *Engine* utama pembuat resep dan strategi *marketing*.
    *   **Midtrans Snap API:** *Payment Gateway* untuk monetisasi sistem *Paywall* (Upgrade PRO).
    *   **DomPDF:** *Rendering* HTML ke dokumen PDF.

**Alur Data Sistem (Diagram Arsitektur):**

```mermaid
graph TD
    A[Pengguna / Browser] -->|Interaksi UI| B(Vue 3 & Tailwind)
    B <-->|Inertia.js Payload| C{Laravel Controller}
    
    C -->|Simpan/Ambil Data| D[(PostgreSQL)]
    C <-->|Prompt Inovasi| E[Google Gemini AI]
    C <-->|Generate Token Snap| F[Midtrans Payment Gateway]
    C -->|Render Cetak Biru| G[DomPDF]
    
    F -->|Webhook / Notifikasi Sukses| C
```

---

## 2. Panduan Pengembang (Instalasi & Konfigurasi)

Ikuti langkah berikut untuk menjalankan proyek GuBah di lingkungan *localhost* Anda.

### Prasyarat Sistem
*   PHP 8.2 atau lebih baru.
*   Node.js (v18+) & NPM.
*   Composer.
*   PostgreSQL berjalan di sistem Anda.

### Langkah Instalasi

1. Kloning repositori dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/username/gubah.git
   cd gubah
   ```

2. Instal dependensi PHP dan Node.js:
   ```bash
   composer install
   npm install
   ```

3. Salin *file* environment dan hasilkan kunci aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Konfigurasi kredensial layanan di *file* `.env`. Sesuaikan parameter berikut:

| Kunci Konfigurasi | Wajib | Deskripsi |
| :--- | :---: | :--- |
| `DB_CONNECTION` | Ya | Ubah menjadi `pgsql` untuk PostgreSQL. |
| `DB_DATABASE` | Ya | Nama *database* Anda. |
| `GEMINI_API_KEY` | Ya | Kunci API Google AI Studio Anda. |
| `MIDTRANS_SERVER_KEY` | Ya | Awali dengan `SB-Mid-server-` untuk mode Sandbox. |
| `MIDTRANS_CLIENT_KEY` | Ya | Awali dengan `SB-Mid-client-` untuk mode Sandbox. |
| `MIDTRANS_IS_PRODUCTION`| Ya | Set ke `false` selama pengembangan lokal. |

5. Jalankan migrasi *database* dan buka akses folder publik (*Storage Link*):
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

6. Jalankan peladen (*server*):
   ```bash
   php artisan serve
   npm run dev
   ```

### Pemecahan Masalah (*Troubleshooting*) Pengembang

*   **Gambar Avatar Tidak Muncul (Windows):** Jika `php artisan storage:link` gagal atau tautan rusak, hapus folder `storage` di dalam direktori `public/` secara manual melalui File Explorer, lalu jalankan ulang perintah `php artisan storage:link`.
*   **Error 500 saat Checkout Midtrans di Localhost:** PHP di Windows sering gagal memverifikasi SSL cURL. Hal ini sudah ditangani di `PaymentController` menggunakan `Http::withoutVerifying()`. Pastikan fungsi ini tidak dihapus selama masa pengembangan.
*   **Webhook Midtrans Expired (419 Error):** Pastikan *endpoint* `/payment/webhook` sudah dikecualikan dari perlindungan CSRF di dalam *file* `bootstrap/app.php`.

---

## 3. Panduan Pengguna (Manual Penggunaan)

Setelah mendaftar dan masuk (*login*), Anda akan diarahkan ke *Dashboard* utama. 

### A. Meracik Resep Inovasi Baru
1. Di halaman *Dashboard*, ketikkan bahan yang Anda miliki (contoh: "Udang, Keju, Tepung") pada kolom input di bagian bawah layar.
2. Tekan **Enter** atau ikon **Kirim**. AI akan meracik resep lengkap dengan alat dan estimasi waktu pembuatan.
3. Untuk memulai inovasi baru, buka menu **Sidebar** (ikon tiga garis di kiri atas) dan klik **Inovasi Baru**.

### B. Menggunakan Kalkulator HPP (Khusus PRO)
1. Setelah AI memberikan resep, klik tombol **Analisis Cuan (HPP & Strategi)** di bagian bawah hasil obrolan.
2. Anda akan dialihkan ke halaman Kalkulator Finansial.
3. Masukkan target margin keuntungan, harga beli masing-masing bahan pokok di pasar daerah Anda, dan takaran yang ingin Anda buat.
4. Sistem akan otomatis menghitung Harga Pokok Penjualan (HPP) per porsi.
5. Klik **Ekspor PDF** untuk mengunduh resep, analisis margin, dan strategi pemasaran menjadi satu cetak biru siap pakai.

### C. Upgrade Akun ke GuBah PRO
Pengguna gratis (*Free*) memiliki batas harian untuk fitur obrolan AI dan tidak dapat mengakses kalkulator finansial.

1. Buka profil Anda (klik Avatar di kanan atas) atau buka Sidebar.
2. Klik tombol **Upgrade ke GuBah Pro**.
3. Di halaman Paywall, klik **Upgrade Sekarang (Rp 49.000)**.
4. Pilih metode pembayaran pada *pop-up* yang muncul (QRIS, GoPay, atau Virtual Account Bank).
5. Selesaikan pembayaran, dan akun Anda akan otomatis berubah menjadi Premium dalam hitungan detik.

> **Catatan Mode Sandbox (Uji Coba):** Selama aplikasi belum rilis resmi, tagihan pembayaran bersifat simulasi. Anda dapat menggunakan [Midtrans Simulator](https://simulator.sandbox.midtrans.com/) untuk menyimulasikan pembayaran *Virtual Account* agar akun berubah menjadi PRO.