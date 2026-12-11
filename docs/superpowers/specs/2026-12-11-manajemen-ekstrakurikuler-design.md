# Manajemen Ekstrakurikuler: Pendaftaran, Absensi, dan Nilai

Status: draf untuk persetujuan. Tanggal: 2026-12-11.

## Maksud dan alasan

Client meminta dua hal di atas katalog ekstrakurikuler yang sudah ada:

1. Manajemen ekstrakurikuler meliputi absensi kehadiran dan nilai ekstrakurikuler.
2. Siswa dapat mendaftar ekstrakurikuler melalui akun masing-masing.

Hari ini ekstrakurikuler hanya katalog untuk landing page SPMB: admin mengelola
`kode`, `nama`, `pembina`, `jadwal`, `deskripsi`, dan `is_aktif`, lalu landing
page menampilkan yang aktif. Belum ada anggota, pendaftaran siswa, absensi
ekskul, atau nilai ekskul.

## Tujuan

- Siswa yang login dapat mendaftar ke lebih dari satu ekstrakurikuler aktif
  untuk tahun ajaran aktif. Pendaftaran menunggu persetujuan pembina atau
  admin, dan siswa dapat melihat statusnya.
- Pembina mencatat kehadiran anggota pada tiap tanggal pertemuan ekskulnya.
- Pembina mencatat predikat per anggota per semester: A = Sangat Baik,
  B = Baik, C = Kurang, D = Sangat Kurang.
- Catatan absensi dapat dilihat pembina, siswa yang bersangkutan, orang tua
  anaknya, dan wali kelas siswanya. Penonton predikat sama seperti absensi,
  ditambah admin untuk pengawasan.
- Ekstrakurikuler berpembina guru hanya dapat dikelola oleh guru yang
  tertaut sebagai pembina, dari area guru. Ekstrakurikuler berpembina
  luar sekolah dikelola pelatih luar itu sendiri dari area pembina
  khusus setelah login. Admin berpermission kelola boleh mengelola
  semua ekskul, termasuk yang sudah berpembina, untuk pengawasan dan
  koreksi; pencatat terakhir selalu tercatat pada barisnya. Admin
  berperan sebagai pengganti terutama bila belum ada pembina tertaut.

## Bukan tujuan (v1)

- Kuota ekstrakurikuler, kewajiban Pramuka, dan kewajiban minimal satu
  ekskul pilihan. Landing page masih menampilkan ketentuan hardcoded
  lama apa adanya; penegakan aturan itu bukan bagian fitur ini.
- Jadwal pertemuan terstruktur, jurnal, materi, jam datang, scan kartu, dan
  notifikasi alpa. Absensi ekskul hanya status per tanggal.
- Export Excel/PDF, integrasi rapor, peringkat, dan keterkaitan biaya
  ekstrakurikuler dengan SPP atau `BiayaPendaftaran`.
- Pendaftaran publik tanpa login, persetujuan orang tua, dan masuk ke
  `RiwayatSiswa` (riwayat terpadu). Aturannya menyatakan halaman itu
  sengaja read-only per rombel dan tidak memuat predikat; predikat ekskul
  adalah modul terpisah dengan pengelompokan lintas rombel.

## Anti-tujuan

- Jangan mengotori data absensi kelas (`absensis`, scan kartu, jam masuk,
  rekap per rombel) dengan baris ekskul.
- Jangan membuka data siswa lain ke pembina di luar ekskulnya, ke siswa,
  orang tua, atau wali kelas di luar cakupannya.
- Jangan menghapus histori anggota yang keluar dari tampilan rekap.

## Batasan dari kode yang ada

- `Ekstrakurikuler.pembina` hari ini teks nama dan hasil resolusi
  `Store/UpdateEkstrakurikulerRequest`: pilihan guru disimpan sebagai nama,
  pilihan luar (`__luar__`) disimpan dari input manual. Tidak ada relasi ke
  `gurus`, sehingga akun guru tidak dapat dipasangkan secara andal ke
  ekskul hanya dari teks itu.
- Pembina bisa dari luar sekolah (informasi tambahan client) dan harus
  bisa login sendiri. Pembina luar pada umumnya tidak punya baris
  `gurus`, jadi ia mendapat akun user dengan role baru `pembina` khusus
  pelatih luar dan area `/pembina` tersendiri. Guru pembina tidak
  memakai role baru ini; mereka tetap di area `guru`.
- Absensi kelas yang ada adalah per rombel per hari dengan status
  `hadir, terlambat, sakit, izin, alpa`, jam datang, metode, dan rekap.
  Anggota ekskul lintas kelas, jadi grouping rombel tidak cocok.
- Belum ada nilai ekskul di sistem. Nilai mapel/CBT adalah domain lain.
- Akun siswa sudah ada: area `siswa` (`auth` + role `siswa`), `User` hasOne
  `Siswa`. Area `guru` memakai role `guru|guru-piket`; guru tertaut ke user
  lewat `gurus.user_id`. Wali kelas adalah guru pada
  `rombels.wali_guru_id`. Orang tua mengakses anak lewat `WaliMurid`
  (pola cek kepemilikan di `Ortu\RiwayatController`).
- Aturan rombel-riwayat yang berlaku: roster operasional hanya anggota
  aktif, rekap historis tetap menampilkan yang sudah keluar, dan kunci
  unik pencatatan harus menyertakan konteksnya (di sini pendaftaran
  ekskul), bukan hanya siswa dan tanggal.

## Pendekatan yang dipilih

### A. Model baru khusus ekstrakurikuler (dipilih)

Tabel dan halaman baru yang terpisah dari absensi kelas, dengan cakupan
berdasarkan pendaftaran ekskul. Pembina guru tertaut lewat
`pembina_guru_id`, pelatih luar lewat `pembina_user_id` dengan role
khususnya, dan admin menjadi pengganti hanya bila keduanya kosong.

Kelebihan: absensi kelas tidak terganggu; roster lintas kelas alami;
kunci unik per konteks jelas. Kekurangan: tabel dan halaman rekap baru,
walau status dan pola rekapnya mengikuti absensi kelas. Untuk pelatih
luar, pendekatan ini memakai controller, service, request, dan partial
yang sama dengan pembina guru; yang berbeda hanya area login dan
tautan kepemilikan ekskulnya.

### B. Menumpang tabel `absensis` (ditolak)

Menyimpan baris ekskul di `absensis` dengan penanda ekskul. Lebih sedikit
tabel, tetapi `absensis` terikat rombel, jam masuk, metode scan, dan
notifikasi alpa; rekap kelas berisiko tercampur dan logika kelas harus
dicabangkan untuk ekskul.

### C. Admin mencatat untuk semua pembina (ditolak)

Bertentangan dengan keputusan bahwa pembina yang mencatat.

## Keputusan yang sudah disepakati

- Absensi dicatat pembina; dilihat pembina, orang tua, siswa, dan wali
  kelas.
- Pendaftaran siswa menunggu persetujuan pembina/admin; siswa boleh ikut
  lebih dari satu ekstrakurikuler.
- Nilai dicatat pembina, bentuk predikat A sampai D dengan label Sangat
  Baik, Baik, Kurang, Sangat Kurang, periode per semester.
- Model baru khusus ekstrakurikuler; pembina bisa dari luar sekolah.
  Pembina luar harus bisa login sendiri: role baru `pembina` khusus
  pelatih luar, area dan dashboard `/pembina`, akun dibuat admin lewat
  manajemen user, dan ekskul tertaut lewat `pembina_user_id`. Guru
  pembina tetap tanpa role baru di area guru. Keputusan ini
  menggantikan keputusan sebelumnya tanpa role baru dan admin mencatat
  untuk pembina luar; admin kini hanya pengganti bila tidak ada
  pembina tertaut.
- Usulan pada playback sebelumnya yang sudah disetujui: status absensi
  tanpa terlambat dan tanpa jam datang, admin hanya menjadi pengganti
  bila ekskul belum punya pembina tertaut, dan admin dapat melihat
  semua untuk pengawasan.
- Akses wali kelas bersifat historis per rombel: guru tetap dapat melihat
  catatan ekstrakurikuler untuk tahun ajaran rombel yang pernah diwalinya,
  tetapi bukan tahun ajaran sesudahnya. Bukan hanya tahun ajaran aktif,
  dan bukan seluruh histori siswa tanpa batas.
- Penonton predikat sama seperti absensi: pembina, siswa, orang tua,
  wali kelas, dan admin.

## Desain data

### Perubahan `ekstrakurikulers`

- Tambah `pembina_guru_id` nullable FK `gurus.id`, `nullOnDelete`.
  Bila guru terhapus, ekskul kembali dikelola admin dan teks pembina
  tetap tersimpan.
- Tambah `pembina_user_id` nullable FK `users.id`, `nullOnDelete`, untuk
  pelatih luar yang login dengan role `pembina`. Tautan user hanya sah
  bila user itu benar-benar berrole `pembina` dan tidak punya record
  guru; tautan guru dan tautan user tidak boleh terisi bersamaan.
  Kepemilikan efektif ekskul adalah tautan guru bila ada, jika tidak
  tautan user, jika tidak keduanya kosong dan admin yang mengelola.
- Tetap pertahankan kolom teks `pembina` apa adanya untuk kompatibilitas
  landing page dan data lama. Tampilan nama pembina memakai nama guru
  terhubung bila ada, jika tidak nama user pembina, jika tidak teks
  manual, supaya rename tidak membuat tampilan basi.
- Form admin berubah: dropdown pembina mengirim `guru:{id}` untuk guru
  aktif, `user:{id}` untuk akun pelatih luar berrole pembina, atau
  nilai kosong untuk tanpa pembina. Tidak ada opsi manual: pembina
  luar harus sudah punya akun, karena pembina yang login sendiri di
  lapangan adalah cara pencatatan yang dipakai fitur ini.
  Request menyelesaikan pilihan menjadi `pembina_guru_id`,
  `pembina_user_id`, dan `pembina`: guru terpilih menyimpan id guru
  dan namanya; user terpilih menyimpan id user dan nama user saat itu;
  kosong menyimpan ketiganya null. Pilihan id yang tidak valid, guru nonaktif, user
  tanpa role pembina, atau user yang juga punya record guru ditolak
  validasi. Akun pelatih luar dibuat admin lewat manajemen user yang
  sudah ada dengan memberi role `pembina`; mencabut role itu membuat
  akses kelola ekskulnya langsung tertutup.
- Backfill data lama: isi `pembina_guru_id` bila teks `pembina` cocok
  dengan tepat satu guru aktif; nama ambigu atau tidak cocok tetap null.

### `pendaftaran_ekskuls` (anggota)

Satu baris per siswa per ekstrakurikuler per tahun ajaran.

- FK: `ekstrakurikuler_id`, `siswa_id`, `tahun_ajaran_id`, semua cascade
  saat induk dihapus.
- `status`: `menunggu`, `diterima`, `ditolak`, `keluar`.
- `disetujui_oleh` dan `disetujui_pada` nullable, FK user `nullOnDelete`;
  `catatan_penolakan` nullable.
- Unique (`ekstrakurikuler_id`, `siswa_id`, `tahun_ajaran_id`).
- Indeks untuk antrean per ekskul/status/tahun ajaran.
- Pendaftaran tidak dibawa otomatis ke tahun ajaran berikutnya: tidak ada
  carry-over di wizard Tahun Ajaran Baru. Satu baris selalu milik satu
  tahun ajaran; pada tahun ajaran baru siswa mendaftar dan disetujui
  ulang. Baris `menunggu`/`ditolak` tahun sebelumnya tetap sebagai
  histori dan tidak muncul di antrean, yang selalu difilter ke tahun
  ajaran aktif.

Transisi:

- Siswa membuat `menunggu`.
- Siswa membatalkan `menunggu` sendiri: baris dihapus, boleh daftar lagi.
  Tidak ada absensi/nilai yang melekat pada status ini.
- Pembina (ekskulnya) atau admin menyetujui `menunggu` menjadi `diterima`,
  atau menolak menjadi `ditolak` dengan catatan opsional.
- Siswa dapat mengundurkan diri dari `diterima` menjadi `keluar`;
  pembina/admin juga dapat mengeluarkan anggota. Baris dan histori
  absensi/nilai tidak dihapus.
- Daftar ulang setelah `ditolak` mengatur baris yang sama kembali ke
  `menunggu` dan membersihkan keputusan sebelumnya. Setelah `keluar`,
  siswa tidak dapat daftar ulang pada tahun yang sama; pembina/admin
  yang mengaktifkan kembali bila perlu (keputusan builder, lihat bawah).

### `absensi_ekskuls`

Satu baris per pendaftaran per tanggal pertemuan.

- FK `pendaftaran_ekskul_id` cascade; `tanggal` date; `status` enum
  `hadir`, `sakit`, `izin`, `alpa`; `keterangan` nullable;
  `dicatat_oleh` nullable FK user `nullOnDelete`.
- Unique (`pendaftaran_ekskul_id`, `tanggal`) mengikuti aturan konteks
  absensi yang sudah ada.
- Tidak ada entitas pertemuan tersendiri: tanggal pada baris adalah
  pertemuan itu. Tidak ada jam datang, metode, berkas, atau notifikasi.

### `nilai_ekskuls`

Satu baris per pendaftaran per semester.

- FK `pendaftaran_ekskul_id` cascade; `semester` enum `ganjil`, `genap`;
  `predikat` enum `A`, `B`, `C`, `D`; `dicatat_oleh` nullable FK user
  `nullOnDelete`.
- Unique (`pendaftaran_ekskul_id`, `semester`).
- Label predikat adalah satu sumber di model:
  A Sangat Baik, B Baik, C Kurang, D Sangat Kurang.

### Relasi model

- `Ekstrakurikuler`: `pembinaGuru()` belongsTo Guru,
  `pembinaUser()` belongsTo User, `pendaftarans()` hasMany.
  Destroy katalog tetap harus mempertimbangkan guard data
  terkait seperti pola modul lain, karena cascade dari FK di atas akan
  menghapus anggota beserta histori absensi dan nilainya.
- `Siswa`: `pendaftaranEkskuls()` hasMany.
- `Guru`: `ekstrakurikulers()` hasMany lewat `pembina_guru_id`.
- `TahunAjaran`: `pendaftaranEkskuls()` hasMany.
- `PendaftaranEkskul`: belongsTo ekskul, siswa, tahun ajaran; hasMany
  absensi dan nilai.

## Aktor, hak akses, dan halaman

### Pembina guru (area guru)

- Hanya guru yang `pembina_guru_id` ekskulnya sama dengan guru milik
  user login yang dapat mengelola ekskul itu: menyetujui/menolak
  pendaftaran, mencatat absensi per tanggal, mengisi nilai per semester,
  dan melihat rekap ekskulnya.
- Guru lain mendapat 403, bukan halaman kosong.
- Ekskul berpembina luar tidak muncul sebagai milik guru mana pun.

### Pembina luar (area pembina)

- Role baru `pembina` khusus pelatih luar. Area `/pembina` hanya untuk
  role itu, dan dashboardnya adalah daftar ekskul yang `pembina_user_id`-
  nya user login. Login diarahkan ke sana lewat `RuteBeranda` seperti
  role lain; user berrole guru tetap diarahkan ke area guru.
- Pelatih luar melakukan aksi kelola yang sama dengan pembina guru:
  menyetujui dan menolak anggota, mencatat absensi per tanggal, mengisi
  predikat per semester, dan melihat rekap ekskulnya. Halaman, service,
  request, dan partial form-nya sama dengan pembina guru; hanya
  gerbang areanya yang berbeda.
- Aksesnya mensyaratkan role `pembina` saat itu juga dan tautan
  `pembina_user_id` yang cocok. User tanpa role itu, atau yang role-nya
  dicabut, tidak dapat mengelola ekskul tersebut walau tautannya masih
  ada; kegagalan cakupan menghasilkan nol ekskul, bukan semua ekskul.
- Pembina luar tidak mendapat akses halaman guru lain dan bukan wali
  kelas untuk fitur ini.

### Admin

- Katalog tetap memakai permission `ekstrakurikulers.view/create/edit/delete`
  yang ada.
- Kelola anggota, absensi, dan nilai untuk semua ekskul, termasuk yang
  sudah berpembina, untuk pengawasan dan koreksi, dan sebagai
  pengganti bila ekskul belum punya pembina tertaut, memakai
  permission baru
  `ekstrakurikulers.kelola`: super-admin mendapatkannya sebagai semua
  permission, role admin ditambah permission ini lewat
  `PermissionSeeder` tanpa mendapat delete katalog.
- Menu admin yang ada tetap satu pintu Ekstrakurikuler; pengelolaan
  anggota/absensi/nilai adalah sub-halaman dari ekskul terkait, bukan
  menu baru terpisah. Struktur persis sub-halaman adalah keputusan
  builder selama mengikuti layout admin yang ada.

### Siswa (area siswa)

- Katalog: ekstrakurikuler `is_aktif` pada tahun ajaran aktif. Bila tidak
  ada tahun ajaran aktif, pendaftaran tidak tersedia dan halaman
  menjelaskannya.
- Mendaftar: hanya siswa aktif yang punya record `Siswa`; satu pendaftaran
  per ekskul per tahun; boleh banyak ekskul. Hasilnya status `menunggu`.
- Halaman milikku: status pendaftaran, roster ekskul yang diterima,
  riwayat absensi ekskulnya, dan predikat per semester. Membatalkan yang
  menunggu dan mengundurkan diri dari yang diterima dari halaman ini.
- Siswa tidak dapat melihat anggota atau catatan siswa lain.

### Orang tua (area ortu)

- Read-only untuk anaknya lewat kepemilikan `WaliMurid` yang sudah
  dipakai: ekskul yang diterima anak, rekap absensi ekskul, dan predikat
  per semester. Penempatan halamannya mengikuti halaman anak yang ada.
- Orang tua tidak ikut mendaftarkan atau menyetujui.

### Wali kelas (area guru, read-only)

- Guru melihat catatan ekskul untuk siswa pada rombel yang
  `wali_guru_id`-nya adalah dirinya: ekskul yang diikuti siswanya,
  ringkasan absensi, dan predikat.
- Cakupannya historis per rombel: guru tetap melihat catatan untuk
  tahun ajaran rombel yang pernah diwalinya (rombel adalah baris
  per tahun ajaran), tetapi tidak melihat tahun ajaran sesudahnya
  saat ia bukan lagi wali siswa tersebut. Cakupan di-query dari
  semua rombel dengan `wali_guru_id` dirinya, lalu pendaftaran
  difilter ke tahun ajaran rombel-rombel itu.
- Ini terpisah dari hak pembina; guru yang merangkap keduanya memakai
  cakupan masing-masing.

## Alur utama

1. Siswa melihat katalog aktif tahun berjalan, mendaftar ke satu atau
   beberapa ekskul. Setiap pendaftaran berstatus `menunggu`.
2. Pembina ekskul menyetujui atau menolak dari antrean anggota, dari
   area guru untuk pembina guru dan dari area pembina untuk pelatih
   luar; admin dapat melakukan hal yang sama untuk semua ekskul.
3. Pada hari kegiatan, pembina memilih tanggal (default hari ini, tidak
   boleh tanggal masa depan), melihat roster anggota `diterima`, dan
   menandai status tiap siswa. Mengirim ulang tanggal yang sama
   memperbarui barisnya (`updateOrCreate` dengan kunci pendaftaran dan
   tanggal) dan pencatatnya menjadi pengirim terakhir.
4. Di akhir semester, pembina mengisi predikat untuk anggota yang
   mengikuti semester itu (`diterima`, termasuk yang sudah `keluar`
   setelah sempat menjadi anggota); mengisi ulang memperbarui
   predikatnya. Predikat yang kosong tetap kosong, tidak diisi otomatis.
5. Siswa, orang tua, dan wali kelas melihat rekap sesuai cakupannya:
   absensi sebagai hitungan per status dari baris yang tercatat dan
   persentase hadir dari baris yang terisi; nilai sebagai predikat per
   semester. Rekap historis tetap memuat anggota yang sudah `keluar`;
   roster input hanya memuat `diterima`. Ini penerapan aturan
   operasional vs historis dari rombel-riwayat pada domain ekskul.

## Validasi penting

- Pendaftaran hanya untuk ekskul aktif, tahun ajaran aktif, siswa aktif,
  dan belum ada baris pada kombinasi yang sama (kecuali reset setelah
  `ditolak` di atas).
- Persetujuan hanya dari status `menunggu`, oleh pembina pemilik ekskul
  atau admin berpermission kelola.
- Absensi hanya untuk pendaftaran `diterima` saat dicatat, tanggal tidak
  di masa depan, status dalam enum. Baris yang sudah tercatat untuk
  anggota yang kemudian `keluar` tidak ikut terhapus.
- Nilai dapat dicatat untuk pendaftaran `diterima` dan untuk pendaftaran
  yang sudah `keluar` (semester yang sempat diikutinya tetap dinilai dan
  tampil di rekap historis); semester `ganjil`/`genap`, predikat `A`
  sampai `D`. Input nilai bukan pencatatan operasional harian, jadi
  aturan rosternya berbeda dari absensi yang hanya untuk `diterima`.
- Semua query halaman orang tua dan wali kelas dicek kepemilikan atau
  cakupan perwalian di server, bukan hanya disembunyikan di tampilan.

## Migrasi dan data awal

Urutan implementasi data: tambah `pembina_guru_id` dan
`pembina_user_id`, lalu tiga tabel baru di atas, lalu `RoleSeeder`
untuk role `pembina` dan `PermissionSeeder` untuk permission kelola
dan grant ke role admin. Instalasi yang sudah berjalan perlu
menjalankan seeder role dan permission itu setelah deploy; ini
dicatat di plan deploy, bukan dilakukan diam-diam oleh migration.

### Checklist deploy

Migration sengaja tidak mengisi seeder. Instalasi yang sudah berjalan
wajib menjalankan kedua perintah ini sekali setelah deploy, dari
`backend/`:

```bash
php artisan db:seed --class=RoleSeeder
php artisan db:seed --class=PermissionSeeder
```

Setelahnya verifikasi: role `pembina` ada, user role admin bisa
`can('ekstrakurikulers.kelola')`, dan login pelatih luar mendarat di
dashboard `/pembina`. Tanpa langkah ini halaman kelola admin akan 403
dan pelatih luar tidak dapat dibuatkan akun.

## Rencana pengujian (garis besar untuk plan)

Test fitur baru, dijalankan dengan `php artisan test` langsung dari
`backend/` (bukan tool lerd):

- Admin: tautan pembina guru dan akun pembina luar tersimpan benar,
  backfill guru, permission kelola (admin boleh,
  tanpa permission ditolak), user tanpa role `pembina` atau yang
  rolenya dicabut tidak dapat mengelola ekskul yang tertaut kepadanya,
  dan login pembina luar diarahkan ke dashboard pembina.
- Pendaftaran: siswa daftar banyak ekskul, duplikat ditolak, daftar saat
  tidak ada tahun aktif ditolak, batal menunggu, setuju/tolak oleh
  pembina sendiri vs pembina lain vs admin, daftar ulang setelah ditolak,
  keluar mempertahankan histori.
- Absensi: pembina ekskul sendiri bisa, pembina ekskul lain 403, roster
  hanya yang diterima, tanggal masa depan ditolak, submit ulang tanggal
  yang sama memperbarui, rekap persentase dari baris terisi, anggota
  keluar tetap ada di rekap historis.
- Nilai: predikat dan labelnya benar, unik per semester, semester
  ganjil dan genap terpisah, anggota diterima dan yang sudah keluar
  bisa dinilai, yang menunggu tidak bisa.
- Penonton: siswa hanya miliknya, orang tua hanya anaknya, wali kelas
  hanya siswa perwaliannya; kasus tetangga ditolak/tidak tampil.
- Regresi: landing page tetap menampilkan ekskul aktif dengan nama
  pembina yang benar, dan `EkstrakurikulerTest` serta test landing yang
  ada tetap hijau.

## Keputusan builder yang masih terbuka

Hal-hal berikut sengaja diserahkan ke builder/plan dan cukup dinyatakan
sebagai usulan saya di dokumen ini, bukan pertanyaan baru ke partner,
kecuali partner mengkoreksinya saat menyetujui dokumen:

- Mengaktifkan kembali anggota `keluar` oleh pembina/admin, atau tidak
  mendukungnya di v1.
- Struktur navigasi sub-halaman admin dan guru (tab per ekskul vs halaman
  terpisah) selama mengikuti layout area masing-masing.
- Penempatan halaman orang tua di halaman anak yang sudah ada.
- Status default pada form absensi massal (usulan: hadir).
- Apakah tanggal absensi boleh sebelum tanggal persetujuan anggota
  (usulan: boleh, pembina dapat mencatat pertemuan yang sudah lewat
  setelah menyetujui anggota).
