# Arah visual situs publik SPMB

Tanggal: 2026-12-09
Status: draft untuk persetujuan
Lingkup: situs publik `backend` (landing SPMB), bukan dashboard terautentikasi

## Intent dan alasan

Pemilik situs tidak puas dengan tampilan publik yang berjalan di produksi. Keluhan mencakup perpaduan warna, tata letak, dan hero yang dianggap kurang menarik. Warna yang sudah dipilih pemilik adalah kertas `#F3EEE3` dan oranye bakar `#D9541E`, keduanya berasal dari situs milik pemilik lain, `katalog.ncode.my.id`. Warna gelapnya belum diputuskan: pemilik ingin mencoba espresso terlebih dahulu, dengan `#111111` sebagai cadangan jika tidak cocok.

Tujuan perubahan ini adalah membuat halaman publik terasa seperti prospek sekolah yang mapan, bukan katalog produk atau poster kampanye, tanpa mengarang data dan tanpa mengubah logika pendaftaran.

## Goals

- Mengganti palet token publik dengan kertas hangat, tinta espresso, dan satu aksen oranye bakar.
- Memberi hero satu pusat perhatian: satu foto, satu headline, satu tombol utama.
- Merapikan ritme section supaya tiap bagian punya satu pekerjaan dan tidak semua memakai kartu identik.
- Menyamakan sumber warna dengan situs katalog pemilik tanpa menyalin pola kontennya.
- Menjaga semua angka dan status tetap berasal dari database dan `App\Support\StatusPendaftaran`.

## Non-goals

- Dashboard `admin`, `guru`, `siswa`, `ortu`, `jurnalistik`, dan halaman `auth` tidak disentuh. Itu sistem Bootstrap Nexus yang terpisah.
- Tidak mengubah aturan pendaftaran, gate `store()`, `GelombangTerbuka`, atau cara status dihitung.
- Tidak menambah testimoni, angka pemasaran, atau klaim yang tidak bisa diverifikasi.
- Tidak menambah fitur baru seperti simulasi biaya atau bilah hotline di putaran ini. Keduanya dicatat sebagai kandidat putaran berikutnya.
- Belum mengganti Nunito dan Poppins. Opsi serif hangat dibuka lagi setelah palet dan hero selesai.

## Anti-goals

- Beranda berubah menjadi katalog produk dengan grid kartu yang sama persis di semua section.
- Oranye bakar dipakai di tombol, ikon, garis, latar, dan badge sekaligus, sampai bukan lagi aksen.
- Warna gelap baru dipakai sebagai dekorasi, bukan sebagai tinta dan panel yang punya alasan.

## Constraints

- Tailwind CSS v4 memakai `@theme` di `resources/css/app.css`, bukan `tailwind.config.js`.
- Font dimuat lewat `bunny()` di `vite.config.js` dan directive `@fonts` di layout. Perubahan font menyentuh build.
- Token lama dipakai sekitar 800 kali di 25+ view publik. View admin memakai variabel CSS `--accent-primary` dari `assets/style.css`, jadi mengganti token Tailwind tidak mengubah dashboard.
- `backend/.ai/rules/app.md`: status "pendaftaran dibuka?" harus dibaca dari `App\Support\StatusPendaftaran`. Badge hero, peringatan form, dan kartu gelombang memakai objek yang sama.
- WCAG AA untuk teks dan fokus, target sentuh minimal 44 px, `prefers-reduced-motion` tetap dihormati.
- Perubahan hanya terlihat di browser setelah `npm run build` atau `npm run dev`.

## Approaches yang dipertimbangkan

1. **Prospek editorial (dipilih).** Kertas sebagai dasar, espresso sebagai tinta, oranye bakar sebagai aksen tunggal. Hero dua kolom dengan satu foto dan satu tombol. Section berjalan di atas kertas dengan garis tipis, panel gelap hanya di hero dan penutup. Cocok dengan palet pemilik dan mengatasi tiga keluhan sekaligus.
2. **Poster kampanye (ditolak).** Oranye sebagai blok dominan dan huruf sangat besar. Berani, tapi berisiko terasa seperti iklan dan melelahkan untuk orang tua calon siswa.
3. **Hangat minimalis (ditolak).** Hampir tanpa panel gelap, banyak ruang kosong. Elegan, tapi berisiko terasa hampa karena motif dan foto harus bekerja sendirian.

Lapis tambahan dari situs katalog: **yang diambil** adalah token warna dan disiplin ritme section, **yang tidak diambil** adalah kartu testimoni bernama, deretan angka pemasaran, dan grid kartu seragam untuk semua kategori. Pola itu punya data nyata di katalog, tidak di situs sekolah, jadi disalin berarti mengarang.

Dial: ENERGY 2, RHYTHM 2, MOTION 2. Gerak tetap satu kali saat masuk viewport dan angka dihitung naik sekali, tanpa loop.

## Keputusan desain

### Palet

| Peran | Token baru | Nilai | Alasan |
| --- | --- | --- | --- |
| Dasar halaman | `--color-canvas` | `#F3EEE3` | Warna pilihan pemilik, sama dengan `background` katalog |
| Permukaan kartu | `--color-surface` | `#FBF8F1` | Selapis lebih terang dari canvas, sama dengan katalog |
| Section berselang | `--color-surface-dim` | `#E4DED0` | Pemisah section tanpa panel gelap baru |
| Garis | `--color-line` | `#D8D1C1` | Batas kartu dan pembaca diagnostik warna |
| Tinta utama dan panel gelap | `--color-ink-900` | `#2B211C` | Espresso, uji coba sesuai permintaan pemilik |
| Panel gelap sekunder | `--color-ink-800` | `#3E322A` | Variasi panel tanpa mengubah identitas |
| Tinta sekunder | `--color-ink-600` | `#5A574F` | Diambil dari katalog, 6,24:1 di atas canvas |
| Aksen | `--color-accent-500` | `#D9541E` | Oranye bakar pilihan pemilik |
| Aksen hover | `--color-accent-400` | `#E06028` | Berasal dari katalog |
| Cincin fokus | `--color-accent-500` | `#D9541E` | Satu warna cukup untuk dua latar |

Kontras yang sudah diukur: espresso versus canvas 13,57:1, `#111111` versus canvas 16,32:1, oranye bakar versus canvas 3,47:1, oranye bakar versus espresso 3,92:1, tinta sekunder versus canvas 6,24:1. Oranye bakar lolos sebagai indikator fokus dan elemen grafis di kedua latar, tetapi **gagal sebagai teks tubuh** di atas canvas. Tombol utama memakai isi oranye dengan teks espresso berukuran besar dan tebal, atau memakai isi espresso dengan teks canvas. Cadangan `#111111` siap dipakai kalau espresso terasa terlalu cokelat saat dilihat di layar.

Radius tetap tiga nilai (8/14/24 px). Bayangan tetap hanya pada navbar saat digulir, skip link, dan lightbox.

### Tipografi

Nunito untuk judul, Poppins untuk tubuh teks, tetap seperti sekarang. Alasannya, perubahan warna dan komposisi sudah cukup besar untuk satu putaran, dan font baru akan menyulitkan penilaian warna.

### Hero

Desktop memakai dua kolom, teks di kiri dan foto di kanan. Di ponsel keduanya bertumpuk dengan urutan baca teks, foto, lalu stat. Deretan stat membentang penuh di bawah kedua kolom.

Isi, dalam urutan baca:

1. Satu baris kecil berisi "Penerimaan Murid Baru Tahun Ajaran 2026/2027" dan status dari `StatusPendaftaran`. Badge status tetap ada karena menandai keadaan nyata, tetapi menyatu dengan baris ini, bukan berdiri sendiri.
2. Satu headline besar berbasis fakta sekolah, contoh "Sekolah para juara, sejak 1965." Frasa "Sekolah Para Juara" dan angka 1965 sudah terbit di halaman Tentang produksi, jadi keduanya dianggap data nyata. Jika `tahun_berdiri` kosong di suatu lingkungan, angkanya tidak ditampilkan. Teks final tetap disetujui pemilik sebelum dipasang.
3. Satu garis oranye pendek sebagai pemisah.
4. Satu tombol utama "Isi formulir pendaftaran" yang benar-benar menuju `route('spmb.pendaftaran') . '#form-pendaftaran'`. Tombol kedua adalah tautan teks "Lihat persyaratan" ke `#alur`. Ini memperbaiki tombol hero saat ini yang bertuliskan "Mulai Pendaftaran" tetapi hanya menggulir ke bagian alur.
5. Satu foto sekolah dengan bingkai sudut bertingkat berwarna aksen. Foto tetap memakai `srcset`, `width`, `height`, dan `loading="eager"`.
6. Deretan stat tipis yang dipisah garis, memakai angka dari database dan akreditasi dari profil sekolah. Baris ini tidak menjadi tiga kartu besar.

### Alokasi aksen

Oranye bakar dipakai untuk satu tombol utama per halaman, yaitu tombol hero di Beranda dan tombol ajakan di akhir Tentang serta Pendaftaran. Tombol navbar, tombol di kartu jalur, dan tombol sekunder memakai isi espresso atau garis espresso. Alasannya, aksen hanya boleh muncul di momen yang paling penting.

### Ritme section

- Section bergantian antara canvas dan surface-dim. Panel gelap yang sudah ada tetap dipertahankan di semua halaman dan diwarnai espresso. Tidak ada panel gelap baru yang ditambahkan.
- Tiap section yang sudah punya paragraf pembuka memakai eyebrow bertanda bintang delapan, judul rata kiri, dan paragraf itu sebelum konten. Putaran ini tidak menulis paragraf pembuka baru untuk section yang belum memilikinya, jadi tidak ada konten baru yang dikarang.
- Kartu memakai garis 1 px espresso dan bayangan tangga Tailwind sesuai katalog pemilik: `shadow-sm` untuk kartu biasa, `shadow-md` untuk kartu jalur, dan `shadow-xl` untuk kartu kuota. Ini menggantikan keputusan sebelumnya yang membuat kartu rata, dan merupakan pengecualian yang disengaja terhadap R-12 atas permintaan pemilik. Bento pada Keunggulan tetap dipakai.
- Jalur, gelombang, dan biaya tetap memakai batang kuota, pill status, dan pasangan label/nilai. Warna status dibaca dari `StatusPendaftaran`, bukan dari kolom warna database.

### Navigasi dan footer

- Navbar dan footer mengikuti token baru. Perilaku navbar transparan hanya di hero dan berubah solid saat digulir tetap dipertahankan.
- Footer panel espresso. Slot media sosial yang kosong dan tautan "Unduh Gambar" pendampingnya dihapus. Alamat, telepon, WhatsApp, email, dan jam pelayanan yang nyata tetap dipertahankan.

### State dan aksesibilitas

- Satu cincin fokus oranye, 3 px, offset 2 px, berlaku di atas canvas maupun espresso. Tidak ada `outline: none` tanpa pengganti.
- Semua tombol dan tautan minimal 44 px tinggi di layar sentuh.
- Halaman daftar berita dan pengumuman tetap punya state kosong dan pesan galat yang menyebut penyebab serta tindakan berikutnya.
- `prefers-reduced-motion` tetap mematikan seluruh gerak.

## File yang kemungkinan disentuh

- `backend/resources/css/app.css`
- `backend/resources/views/layouts/spmb.blade.php`
- `backend/resources/views/spmb/partials/*.blade.php` terutama `navbar`, `hero`, `footer`, `keunggulan`, `jalur-seleksi`, `gelombang`, `biaya`, `kontak2`
- `backend/resources/views/spmb/{home,about,guru,berita/*,pengumuman/*,pendaftaran,kebijakan-privasi}.blade.php` untuk migrasi nama token
- `backend/vite.config.js` hanya jika font ikut diubah, yang tidak masuk putaran ini

## Keputusan pemilik

Semua panel gelap yang sudah ada tetap dipertahankan dan diwarnai espresso. Espresso dipakai lebih dulu. Jika setelah dilihat di layar pemilik tidak cocok, warna akan diganti ke `#111111` atau warna lain yang dipilih pemilik.

## Catatan pelaksanaan

Nama token lama (`primary`, `secondary`, `accent`, `kertas`, `ink`) dipertahankan agar tidak mengubah ratusan kelas di dua puluh lima hơn view. Nilainya saja yang diganti ke palet baru. Ini mengurangi risiko regresi dan menjaga dashboard tetap aman karena dashboard memakai variabel `--accent-primary` dari CSS Nexus, bukan token Tailwind ini.

## Verifikasi

- Jalankan `npm run build`, lalu buka tiap menu publik di lingkungan lokal dan pastikan tidak ada kesalahan konsol.
- Ukur kontras pasangan teks dan latar yang dipakai, termasuk cincin fokus di atas panel gelap dan kertas.
- Periksa lebar 375 px untuk overflow, ukuran tombol, dan perilaku menu.
- Telusuri keyboard: tab mengikuti urutan baca, fokus terlihat, Escape menutup menu mobile.
- Klik tombol hero dan pastikan tujuannya formulir, bukan bagian alur.
- Jalankan `vendor/bin/pint --dirty --format agent` jika ada file PHP yang berubah, lalu `php artisan test --compact` sesuai perubahan.

## Diserahkan ke pelaksana

- Presisi hex akhir untuk panel sekunder dan teks redup selama nilainya masih lolos kontras.
- Kata-kata final headline hero, selama hanya memakai fakta yang ada di sistem.
- Pemilihan antara espresso dan `#111111` setelah palet dilihat di layar.
- Penundaan bilah hotline dan simulasi biaya ke putaran berikutnya.
