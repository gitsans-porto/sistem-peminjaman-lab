# Analisis Alur Peminjaman Lab (Sisi Mahasiswa)

Dokumen ini menjelaskan secara bertahap seluruh proses peminjaman laboratorium dari sisi **Mahasiswa**—mulai dari membuka beranda, memilih jalur peminjaman (*Jadwal Tetap* atau *Non-Jadwal*), mengambil kunci, mengembalikan kunci, hingga peminjaman berstatus **Selesai** dan masuk ke halaman **Riwayat**—beserta lokasi file, baris kode, dan cara kerjanya.

---

## 1. Gambaran Besar Alur & Status

Di sistem ini terdapat **2 jalur peminjaman** untuk mahasiswa:

1. **Jalur A — Jadwal Tetap (`tipe_peminjaman = 'jadwal_tetap'`)**  
   Mahasiswa (Keting) mengonfirmasi jadwal rutin kelasnya hari ini di Beranda. Status langsung **`disetujui`** tanpa perlu persetujuan Aslab/Admin, lalu bisa langsung mengambil kunci. Jika kelas tidak jadi memakai lab, Keting dapat menekan **Batalkan** (`status = 'dibatalkan'`) sehingga lab tersebut kembali terbaca **Tersedia** bagi kelas lain.
2. **Jalur B — Non-Jadwal / Pengajuan Baru (`tipe_peminjaman = 'non_jadwal'`)**  
   Mahasiswa mengisi form pengajuan peminjaman. Status awal adalah **`pending`** (menunggu persetujuan Aslab). Setelah disetujui Aslab (`status = 'disetujui'`), mahasiswa dapat mengambil kunci.

### Siklus Status
- **Tabel `peminjamans` (`status`):**
  - Aktif (tampil di Beranda): `pending`, `disetujui`
  - Selesai / Akhir (tampil di Riwayat): `selesai`, `ditolak`, `dibatalkan`
- **Tabel `log_kuncis` (`status_kunci`):**
  - `belum_diambil` → `sedang_dipinjam` (saat **Ambil Kunci**) → `sudah_dikembalikan` (saat **Kembalikan Kunci**)

---

## 2. Tabel Database yang Terlibat

1. **`peminjamans`** ([create_peminjamans_table.php](file:///c:/laragon/www/sistem-peminjaman-lab/database/migrations/2026_11_13_101304_create_peminjamans_table.php) & [add_selesai_and_dibatalkan_status](file:///c:/laragon/www/sistem-peminjaman-lab/database/migrations/2026_12_03_223651_add_selesai_and_dibatalkan_status_to_peminjamans_table.php)): menyimpan data pengajuan/konfirmasi peminjaman, tipe (`jadwal_tetap` / `non_jadwal`), tanggal, jam, keperluan, dan `status`.
2. **`log_kuncis`** ([create_log_kuncis_table.php](file:///c:/laragon/www/sistem-peminjaman-lab/database/migrations/2026_11_13_101311_create_log_kuncis_table.php)): terhubung ke `peminjamans` lewat `peminjaman_id`, mencatat `nomor_identitas_ktm`, `nama_penitip`, `status_kunci`, `waktu_diambil`, `waktu_dikembalikan`, dan `catatan_kondisi`.
3. **`jadwal_tetaps`** ([create_jadwal_tetaps_table.php](file:///c:/laragon/www/sistem-peminjaman-lab/database/migrations/2026_11_13_101253_create_jadwal_tetaps_table.php) & [add_angkatan](file:///c:/laragon/www/sistem-peminjaman-lab/database/migrations/2026_11_28_032533_add_angkatan_to_jadwal_tetaps_table.php)): menyimpan jadwal rutin per `lab_id`, `hari`, `kelas_prodi`, dan `angkatan`.
4. **`labs`**: menyimpan data lab dan enum `status` (`tersedia` / `maintenance` via `App\Enums\LabStatus`).
5. **`users`**: menyimpan `kelas_jurusan`, `angkatan`, `nim_nip`, dan `name` milik mahasiswa.

---

## 3. Penjelasan Bertahap (Dari Awal Sampai Selesai)

### Tahap 1: Membuka Beranda Mahasiswa
- **Route:** `GET /mahasiswa/beranda` → `mahasiswa.beranda` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L51))
- **Controller:** `MahasiswaController@beranda` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L36-L99))
- **View:** [beranda.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/beranda.blade.php)

**Cara kerja:**
1. Mengambil `$peminjamanAktif` milik user yang login dengan `whereIn('status', ['pending', 'disetujui'])` beserta relasi `lab` dan `logKunci` (`latest()->first()`).
2. Menentukan nama hari ini (`senin`–`minggu`) melalui helper `hariIni()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L19-L32)) berdasarkan `now()->dayOfWeekIso` (timezone `Asia/Makassar` di [config/app.php](file:///c:/laragon/www/sistem-peminjaman-lab/config/app.php#L68)).
3. Mengambil `JadwalTetap` hari ini yang cocok dengan `kelas_prodi == $mahasiswa->kelas_jurusan` dan `angkatan == $mahasiswa->angkatan`.
4. Mengecek ke tabel `peminjamans` untuk hari ini (`tipe_peminjaman = 'jadwal_tetap'`), lalu memfilter `$jadwalHariIni` agar **hanya jadwal yang belum diproses (`null`)** yang tampil di card *"Jadwal tetap kelas Anda hari ini"*.
5. Mengecek seluruh jadwal hari ini di semua kelas untuk menyusun `$labTerjadwal`. Jika ada jadwal yang belum dibatalkan pada sebuah lab, card *"Lab tersedia hari ini"* menandainya sebagai **Terjadwal (`nama_kelas`)**; jika sudah dibatalkan, lab kembali bertanda **Tersedia**.

---

### Tahap 2A (Jalur Jadwal Tetap): Konfirmasi atau Batalkan Jadwal
- **Route:**
  - Konfirmasi: `POST /mahasiswa/jadwal-tetap/{jadwal}/konfirmasi` → `mahasiswa.jadwal.konfirmasi` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L64))
  - Batalkan: `POST /mahasiswa/jadwal-tetap/{jadwal}/batalkan` → `mahasiswa.jadwal.batalkan` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L65))
- **Controller:** `konfirmasiJadwal()`, `batalkanJadwal()`, `pastikanJadwalMilikMahasiswa()`, `simpanStatusJadwal()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L101-L216))
- **View:** Card *"Jadwal tetap kelas Anda hari ini"* di [beranda.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/beranda.blade.php#L108-L133)

**Cara kerja:**
1. **`pastikanJadwalMilikMahasiswa($jadwal)`**: memvalidasi bahwa `$jadwal` benar-benar milik `kelas_jurusan`, `angkatan`, dan `hariIni()` mahasiswa yang login. Jika tidak cocok, langsung `abort(403)`.
2. Jika tombol **Konfirmasi Jadwal** ditekan (`konfirmasiJadwal()`):
   - Mengecek apakah lab berstatus `LabStatus::Maintenance`; jika ya, ditolak dengan pesan error.
   - Memanggil `simpanStatusJadwal($jadwal, 'disetujui')` yang melakukan `Peminjaman::updateOrCreate(...)` untuk hari ini dengan `tipe_peminjaman = 'jadwal_tetap'` dan `status = 'disetujui'`.
   - Hasilnya: jadwal hilang dari card *Jadwal Tetap* dan langsung muncul di card *Status Peminjaman* dengan badge **Disetujui**.
3. Jika tombol **Batalkan** ditekan (`batalkanJadwal()`):
   - Memanggil `simpanStatusJadwal($jadwal, 'dibatalkan')` untuk mencatat status `'dibatalkan'` pada hari ini.
   - Hasilnya: jadwal hilang dari Beranda, masuk ke **Riwayat**, dan lab terkait tidak lagi terkunci di `$labTerjadwal` sehingga bisa dipinjam kelas lain.

---

### Tahap 2B (Jalur Non-Jadwal): Mengajukan Peminjaman Baru
- **Route:**
  - Form: `GET /mahasiswa/ajukan-peminjaman` → `mahasiswa.ajukan` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L60))
  - Simpan: `POST /mahasiswa/ajukan-peminjaman` → `mahasiswa.ajukan.store` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L61))
- **Controller:** `ajukan()` & `storeAjukan()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L220-L252))
- **View:** [ajukan.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/ajukan.blade.php#L31-L91)

**Cara kerja:**
1. Halaman form menampilkan daftar lab. Lab dengan `status === \App\Enums\LabStatus::Maintenance` otomatis diberi atribut `disabled` dan label `(Maintenance - Tidak bisa dipinjam)`.
2. Saat form dikirim ke `storeAjukan()`:
   - Memvalidasi `lab_id`, `tanggal_peminjaman`, `jam_mulai`, `jam_selesai` (`after:jam_mulai`), dan `keperluan`.
   - Melakukan pengecekan ulang di backend: jika lab berstatus `LabStatus::Maintenance`, pengajuan ditolak (`withErrors`).
   - Menyimpan record baru ke `peminjamans` dengan `tipe_peminjaman = 'non_jadwal'` dan `status` default `'pending'`.
3. Mahasiswa diarahkan kembali ke Beranda. Di card *Status Peminjaman*, tampil badge **Pending** dan tombol **Batalkan** saja (tombol *Ambil Kunci* belum muncul sebelum status berubah menjadi `disetujui` oleh Aslab).

---

### Tahap 3: Pembatalan Peminjaman Aktif (Sebelum Kunci Diambil)
- **Route:** `POST /mahasiswa/peminjaman/{peminjaman}/batalkan` → `mahasiswa.peminjaman.batalkan` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L66))
- **Controller:** `batalkanPeminjaman()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L122-L133))
- **View:** Tombol **Batalkan** di card *Status Peminjaman* ([beranda.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/beranda.blade.php#L75-L94))

**Cara kerja:**
1. Memastikan `$peminjaman->user_id === auth()->id()`.
2. Jika status masih `'pending'` atau `'disetujui'`, status diubah menjadi `'dibatalkan'`.
3. Peminjaman tidak lagi tampil di Beranda dan otomatis tercatat di halaman **Riwayat**.

---

### Tahap 4: Pengambilan Kunci (Saat Status `disetujui`)
- **Route:** `POST /mahasiswa/peminjaman/{peminjaman}/ambil-kunci` → `mahasiswa.peminjaman.ambil-kunci` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L67))
- **Controller:** `ambilKunci()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L135-L156))
- **View:** Tombol **Ambil Kunci** & modal `#ambilKunciModal` ([beranda.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/beranda.blade.php#L77-L81) & `#ambilKunciModal`)

**Cara kerja:**
1. Saat status peminjaman `'disetujui'` dan `logKunci?->status_kunci` belum `'sedang_dipinjam'`, tombol **Ambil Kunci** muncul berdampingan dengan **Batalkan**.
2. Menekan **Ambil Kunci** membuka modal `#ambilKunciModal` (*Konfirmasi Pengambilan Kunci* + instruksi menaruh KTM fisik di meja kunci Ruang Server).
3. Menekan **Ya, Ambil Kunci** mengirim request ke `ambilKunci()`:
   - Mengecek kepemilikan (`user_id === auth()->id()`) dan memastikan `status === 'disetujui'`.
   - Menyimpan/memperbarui tabel `log_kuncis` via `LogKunci::updateOrCreate(...)`:
     - `nomor_identitas_ktm` = `auth()->user()->nim_nip`
     - `nama_penitip` = `auth()->user()->name`
     - `status_kunci` = `'sedang_dipinjam'`
     - `waktu_diambil` = `now()`
4. Setelah redirect ke Beranda, karena `logKunci->status_kunci === 'sedang_dipinjam'`, tampilan tombol di card *Status Peminjaman* otomatis berubah menjadi satu tombol penuh **Kembalikan Kunci**.

---

### Tahap 5: Pengembalian Kunci & Penyelesaian Peminjaman
- **Route:** `POST /mahasiswa/peminjaman/{peminjaman}/kembalikan-kunci` → `mahasiswa.peminjaman.kembalikan-kunci` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L68))
- **Controller:** `kembalikanKunci()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L158-L186))
- **View:** Tombol **Kembalikan Kunci** & modal `#kembalikanKunciModal` ([beranda.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/beranda.blade.php#L67-L74) & `#kembalikanKunciModal`)

**Cara kerja:**
1. Menekan **Kembalikan Kunci** membuka modal `#kembalikanKunciModal` yang menampilkan:
   - Ringkasan peminjaman (mata kuliah, lab, tanggal & jam, status kunci `Sedang dipinjam`).
   - Input wajib `catatan_kondisi` (*Catatan kondisi lab*).
   - Peringatan untuk mengambil kembali KTM dari meja kunci Ruang Server.
2. Menekan **Konfirmasi Pengembalian** mengirim request ke `kembalikanKunci()`:
   - Memvalidasi kepemilikan user, status `'disetujui'`, dan `catatan_kondisi` (`required|string|max:500`).
   - Memperbarui record di `log_kuncis`:
     - `status_kunci` = `'sudah_dikembalikan'`
     - `waktu_dikembalikan` = `now()`
     - `catatan_kondisi` = input catatan mahasiswa
   - Mengubah kolom `status` di tabel `peminjamans` menjadi **`'selesai'`**.
3. Setelah redirect ke Beranda, karena status sudah `'selesai'`, peminjaman hilang dari card *Status Peminjaman* (kembali ke kondisi *"Belum ada peminjaman aktif"*).

---

### Tahap 6: Melihat Hasil di Halaman Riwayat Mahasiswa
- **Route:** `GET /mahasiswa/riwayat` → `mahasiswa.riwayat` ([routes/web.php](file:///c:/laragon/www/sistem-peminjaman-lab/routes/web.php#L52))
- **Controller:** `riwayat()` ([MahasiswaController.php](file:///c:/laragon/www/sistem-peminjaman-lab/app/Http/Controllers/MahasiswaController.php#L256-L265))
- **View:** [riwayat.blade.php](file:///c:/laragon/www/sistem-peminjaman-lab/resources/views/mahasiswa/riwayat.blade.php)

**Cara kerja:**
1. Mengambil semua data `Peminjaman` milik `auth()->id()` dengan `whereIn('status', ['selesai', 'ditolak', 'dibatalkan'])` diurutkan dari yang terbaru (`latest()`).
2. Menampilkan tabel berisi `No`, `Lab`, `Mata Kuliah`, `Waktu`, dan badge `Status` (`Selesai`, `Ditolak`, atau `Dibatalkan`).

---

## 4. Catatan Analisis Kondisi Kode Saat Ini
1. **Validasi bentrok jadwal di `storeAjukan()`:** Saat ini `storeAjukan()` sudah memblokir lab yang `Maintenance`, namun belum memeriksa bentrok jam terhadap `jadwal_tetaps` (yang belum dibatalkan) atau peminjaman lain yang sudah `disetujui` pada tanggal & jam yang sama.
2. **Satu peminjaman aktif di Beranda:** Query `$peminjamanAktif` memakai `->latest()->first()`, sehingga card *Status Peminjaman* selalu menampilkan 1 peminjaman aktif paling baru milik mahasiswa tersebut.
