# KAI SIGAP - Sistem Informasi Gangguan dan Penanganan TI

Aplikasi web pelaporan dan penanganan gangguan TI **KAI SIGAP** menggunakan **PHP** dan **MySQL** untuk dijalankan pada **XAMPP**.

## Cara Menjalankan di XAMPP

1. Salin folder proyek `kai-sigap` ke direktori `htdocs` XAMPP Anda:
   - Contoh: `C:\xampp\htdocs\kai-sigap`
2. Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` di browser.
4. Klik tab **Import** (atau buat database bernama `kai_sigap`), lalu pilih file:
   - `database/kai_sigap.sql`
   - Klik **Go / Import** untuk membuat tabel beserta seluruh data awal.
5. Jika konfigurasi MySQL XAMPP Anda menggunakan port atau password berbeda dari default (`root` tanpa password), sesuaikan file `config/database.php`.
6. Buka aplikasi di browser:
   - `http://localhost/kai-sigap`

## Akun Demo (Sesuai Peran)

| Peran | Email | Kata Sandi |
| :--- | :--- | :--- |
| **Pegawai** | `pegawai@kai.id` | `pegawai123` |
| **Teknisi** | `teknisi@kai.id` | `teknisi123` |
| **Admin** | `admin@kai.id` | `admin123` |

## Fitur Utama

- **Login Glassmorphism** dengan opsi *Ingat Saya*, modal *Lupa Kata Sandi?*, dan tombol pengisi akun cepat.
- **Pegawai**: Dashboard ringkas + 7 kategori gangguan cepat, form **Buat Tiket** 3 langkah dengan unggah file drag & drop (maks. 5 file, 50 MB/file), **Tiket Saya**, **Layanan IT**, **Panduan & Solusi**, **Pengumuman**, dan **Percakapan Tiket** dengan lampiran.
- **Teknisi**: Dashboard **Penanganan Tiket** dengan 4 kartu KPI, **Antrian Penanganan**, **Daftar Tiket**, **Import Tiket** berdasarkan nomor tiket (menambah teknisi pendamping tanpa mengubah teknisi utama), pembaruan status tiket, dan komunikasi tiket.
- **Admin**: Dashboard analitik dengan grafik progres status & donut chart prioritas, **Semua Tiket**, **Riwayat Tiket** dengan ekspor **PDF** (cetak) dan **Excel** (`.xls`), pengelolaan **Edit/Tambah Panduan & Solusi**, serta pembuatan **Pengumuman** baru.
