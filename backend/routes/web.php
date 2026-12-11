<?php

use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\AbsensiEkskulController as AdminAbsensiEkskulController;
use App\Http\Controllers\Admin\BiayaPendaftaranController;
use App\Http\Controllers\Admin\BrosurController;
use App\Http\Controllers\Admin\CalonSiswaController;
use App\Http\Controllers\Admin\Cbt\ExamAnswerController;
use App\Http\Controllers\Admin\Cbt\ExamController as CbtExamController;
use App\Http\Controllers\Admin\Cbt\ExamMonitoringController as CbtMonitoringController;
use App\Http\Controllers\Admin\Cbt\ExamQuestionController as CbtQuestionController;
use App\Http\Controllers\Admin\Cbt\ExamQuestionImageController as CbtQuestionImageController;
use App\Http\Controllers\Admin\Cbt\ExamResultController;
use App\Http\Controllers\Admin\Cbt\ExamTokenController as CbtTokenController;
use App\Http\Controllers\Admin\Cbt\QuestionBankController;
use App\Http\Controllers\Admin\Cbt\QuestionBankQuestionController;
use App\Http\Controllers\Admin\Cbt\SoalImportController;
use App\Http\Controllers\Admin\Cbt\SoalImportPreviewController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EkstrakurikulerController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\GelombangController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\JalurPendaftaranController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KuotaPendaftaranController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\MateriController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NilaiEkskulController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PembayaranLainnyaController;
use App\Http\Controllers\Admin\PendaftaranEkskulController;
use App\Http\Controllers\Admin\PengampuController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PengumumanController;
use App\Http\Controllers\Admin\ProfilSekolahController;
use App\Http\Controllers\Admin\RencanaAngsuranController;
use App\Http\Controllers\Admin\RiwayatKelasController;
use App\Http\Controllers\Admin\RiwayatSiswaController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RombelController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\TahunAjaranBaruController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\TugasController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WhatsappController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\Elearning\BerkasController as ElearningBerkasController;
use App\Http\Controllers\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Guru\AbsensiEkskulController as GuruAbsensiEkskulController;
use App\Http\Controllers\Guru\AbsensiIzinController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\EkstrakurikulerController as GuruEkstrakurikulerController;
use App\Http\Controllers\Guru\NilaiEkskulController as GuruNilaiEkskulController;
use App\Http\Controllers\Jurnalistik\BeritaController as JurnalistikBeritaController;
use App\Http\Controllers\Jurnalistik\DashboardController as JurnalistikDashboardController;
use App\Http\Controllers\Jurnalistik\KategoriController as JurnalistikKategoriController;
use App\Http\Controllers\Jurnalistik\KomentarController as JurnalistikKomentarController;
use App\Http\Controllers\Jurnalistik\MediaController as JurnalistikMediaController;
use App\Http\Controllers\Jurnalistik\TagController as JurnalistikTagController;
use App\Http\Controllers\Ortu\DashboardController as OrtuDashboardController;
use App\Http\Controllers\Ortu\EkstrakurikulerController as OrtuEkstrakurikulerController;
use App\Http\Controllers\Ortu\ProfilController as OrtuProfilController;
use App\Http\Controllers\PetugasPpdb\DashboardController as PetugasPpdbDashboardController;
use App\Http\Controllers\Siswa\BerkasController;
use App\Http\Controllers\Siswa\DashboardController;
use App\Http\Controllers\Siswa\EkstrakurikulerController as SiswaEkstrakurikulerController;
use App\Http\Controllers\Siswa\MateriController as SiswaMateriController;
use App\Http\Controllers\Siswa\PendaftaranController;
use App\Http\Controllers\Siswa\ProfilController;
use App\Http\Controllers\Siswa\RiwayatController;
use App\Http\Controllers\Siswa\TugasController as SiswaTugasController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpmbController;
use App\Models\BerkasCalonSiswa;
use App\Models\ProfilSekolah;
use App\Services\TokenKartuSiswa;
use App\Support\RuteBeranda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

Route::get('/', [SpmbController::class, 'home'])->name('spmb.home');
Route::get('/pendaftaran', [SpmbController::class, 'create'])->name('spmb.pendaftaran');
Route::get('/tentang', [SpmbController::class, 'about'])->name('spmb.about');
Route::get('/guru', [SpmbController::class, 'guru'])->name('spmb.guru');
Route::get('/guru/{guru}/foto', [SpmbController::class, 'fotoGuru'])->name('spmb.guru.foto');
Route::post('/pendaftaran', [SpmbController::class, 'store'])->name('spmb.store')->middleware('throttle:pendaftaran');
Route::get('/pengumuman', [SpmbController::class, 'pengumumanIndex'])->name('spmb.pengumuman.index');
Route::get('/pengumuman/{pengumuman}', [SpmbController::class, 'pengumumanShow'])->name('spmb.pengumuman.show');

Route::get('/kebijakan-privasi', function () {
    return view('spmb.kebijakan-privasi');
})->name('kebijakan-privasi');

Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/{berita:slug}', [BeritaController::class, 'show'])->name('berita.show');
Route::post('/berita/{berita:slug}/komentar', [BeritaController::class, 'storeKomentar'])
    ->middleware('throttle:komentar-berita')
    ->name('berita.komentar.store');
Route::post('/berita/{berita:slug}/suka', [BeritaController::class, 'toggleLike'])
    ->middleware('auth')
    ->name('berita.like');
Route::post('/berita/{berita:slug}/baca', [BeritaController::class, 'recordRead'])
    ->name('berita.read');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Dokumen privat (berkas PPDB, sertifikat, bukti pembayaran) — isi path
// divalidasi controller agar tidak bisa jadi open redirect/arbitrary read.
Route::middleware('auth')->group(function () {
    Route::get('/dokumen/berkas/{berkas}/{field}', [DokumenController::class, 'berkas'])
        ->whereIn('field', BerkasCalonSiswa::UPLOADABLE)
        ->name('dokumen.berkas');
    Route::get('/dokumen/sertifikat/{sertifikat}', [DokumenController::class, 'sertifikat'])->name('dokumen.sertifikat');
    Route::get('/dokumen/pembayaran/{pembayaran}', [DokumenController::class, 'pembayaran'])->name('dokumen.pembayaran');
    Route::get('/dokumen/pembayaran-lainnya/{pembayaranLainnya}', [DokumenController::class, 'pembayaranLainnya'])->name('dokumen.pembayaran-lainnya');

    // Bukti sakit/izin. Disajikan lewat route terotorisasi karena berkasnya
    // berisi informasi kesehatan siswa dan berada di disk privat.
    Route::get('/dokumen/absensi/{absensi}', [DokumenController::class, 'absensi'])->name('dokumen.absensi');

    // Lampiran materi dan berkas tugas siswa tidak berada di disk publik,
    // jadi penyajiannya harus lewat route yang memeriksa hak akses.
    Route::get('/elearning/materi/{materi}/berkas', [ElearningBerkasController::class, 'materi'])->name('elearning.materi.berkas');
    Route::get('/elearning/pengumpulan/{pengumpulan}/berkas', [ElearningBerkasController::class, 'pengumpulan'])->name('elearning.pengumpulan.berkas');
});

Route::prefix('siswa')->name('siswa.')->middleware(['auth', 'role:siswa'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pendaftaran', PendaftaranController::class)->name('pendaftaran');
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::get('/kelas', [RiwayatController::class, 'kelas'])->name('kelas');
    Route::get('/riwayat', [RiwayatController::class, 'riwayat'])->name('riwayat');
    Route::get('/absensi', [RiwayatController::class, 'absensi'])->name('absensi');
    Route::get('/kartu', function () {
        $siswa = auth()->user()?->siswa;
        abort_if($siswa === null, 404);
        $siswa->load(['user', 'calonSiswa.berkasCalonSiswa', 'kelas', 'tahunAjaran']);
        $sekolah = ProfilSekolah::aktif();
        $siswaList = collect([(object) [
            'nama' => $siswa->user?->name ?? $siswa->calonSiswa?->nama_lengkap ?? '-',
            'nisn' => $siswa->nisn ?? '-',
            'kelas' => $siswa->kelas?->nama_kelas ?? '-',
            'foto' => $siswa->calonSiswa?->berkasCalonSiswa?->foto_path
                ? route('dokumen.berkas', [$siswa->calonSiswa->berkasCalonSiswa, 'foto_path'])
                : null,
            'qr' => (string) QrCode::size(120)->generate(TokenKartuSiswa::generate($siswa->id)),
        ]]);

        return view('admin.siswas.kartu-siswa', [
            'siswaList' => $siswaList,
            'tahunAjaran' => $siswa->tahunAjaran?->nama_tahun_ajaran,
            'sekolah' => $sekolah,
        ]);
    })->name('kartu');
    Route::get('/materi', [SiswaMateriController::class, 'index'])->name('materi.index');
    Route::get('/materi/{materi}', [SiswaMateriController::class, 'show'])->name('materi.show');
    Route::get('/tugas', [SiswaTugasController::class, 'index'])->name('tugas.index');
    Route::get('/tugas/rekap', [SiswaTugasController::class, 'rekap'])->name('tugas.rekap');
    Route::get('/tugas/{tugas}', [SiswaTugasController::class, 'show'])->name('tugas.show');
    Route::post('/tugas/{tugas}/kumpul', [SiswaTugasController::class, 'kumpul'])->name('tugas.kumpul');
    Route::get('/ekstrakurikuler', [SiswaEkstrakurikulerController::class, 'index'])->name('ekstrakurikuler.index');
    Route::post('/ekstrakurikuler/{ekstrakurikuler}/daftar', [SiswaEkstrakurikulerController::class, 'daftar'])->name('ekstrakurikuler.daftar');
    Route::get('/ekstrakurikuler-saya', [SiswaEkstrakurikulerController::class, 'saya'])->name('ekstrakurikuler.saya');
    Route::delete('/ekstrakurikuler-saya/{pendaftaranEkskul}', [SiswaEkstrakurikulerController::class, 'batalkan'])->name('ekstrakurikuler.batalkan');
    // Upload ulang berkas yang diminta admin untuk diperbaiki (M9).
    Route::put('/berkas', [BerkasController::class, 'update'])->name('berkas.update');
});

Route::prefix('ortu')->name('ortu.')->middleware(['auth', 'role:orang-tua'])->group(function () {
    Route::get('/dashboard', [OrtuDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [OrtuProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [OrtuProfilController::class, 'update'])->name('profil.update');
    Route::get('/anak/{waliMurid}', [OrtuDashboardController::class, 'show'])->name('anak');
    Route::get('/anak/{waliMurid}/riwayat', [App\Http\Controllers\Ortu\RiwayatController::class, 'show'])->name('anak.riwayat');
    Route::get('/anak/{waliMurid}/ekstrakurikuler', [OrtuEkstrakurikulerController::class, 'show'])->name('anak.ekstrakurikuler');
    Route::get('/materi', [App\Http\Controllers\Ortu\MateriController::class, 'index'])->name('materi.index');
    Route::get('/materi/{materi}', [App\Http\Controllers\Ortu\MateriController::class, 'show'])->name('materi.show');
    Route::get('/tugas', [App\Http\Controllers\Ortu\TugasController::class, 'index'])->name('tugas.index');
    Route::get('/tugas/rekap', [App\Http\Controllers\Ortu\TugasController::class, 'rekap'])->name('tugas.rekap');
    Route::get('/tugas/{tugas}', [App\Http\Controllers\Ortu\TugasController::class, 'show'])->name('tugas.show');
});

Route::prefix('guru')->name('guru.')->middleware(['auth', 'role:guru|guru-piket'])->group(function () {
    Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [App\Http\Controllers\Guru\ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [App\Http\Controllers\Guru\ProfilController::class, 'update'])->name('profil.update');
    Route::get('/absensi', [GuruAbsensiController::class, 'show'])->name('absensi');
    Route::get('/absensi/cari', [GuruAbsensiController::class, 'cari'])->name('absensi.cari');
    Route::post('/absensi/pilih', [GuruAbsensiController::class, 'pilih'])->name('absensi.pilih');
    Route::post('/absensi/scan', [GuruAbsensiController::class, 'scan'])
        ->name('absensi.scan')
        ->middleware('throttle:absensi-scan');
    Route::post('/absensi/manual', [GuruAbsensiController::class, 'manual'])
        ->name('absensi.manual');
    Route::post('/absensi/izin', [AbsensiIzinController::class, 'store'])->name('absensi.izin');
    Route::post('/absensi/izin/{absensi}/bukti', [AbsensiIzinController::class, 'storeBukti'])->name('absensi.izin.bukti');
    Route::get('/ekstrakurikuler', [GuruEkstrakurikulerController::class, 'index'])->name('ekstrakurikuler.index');
    Route::get('/ekstrakurikuler/wali', [GuruEkstrakurikulerController::class, 'wali'])->name('ekstrakurikuler.wali');
    Route::get('/ekstrakurikuler/wali/{siswa}', [GuruEkstrakurikulerController::class, 'waliSiswa'])->name('ekstrakurikuler.wali.siswa');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/anggota', [GuruEkstrakurikulerController::class, 'anggota'])->name('ekstrakurikuler.anggota');
    Route::patch('/ekstrakurikuler/{ekstrakurikuler}/anggota/{pendaftaranEkskul}/status', [GuruEkstrakurikulerController::class, 'ubahStatus'])->name('ekstrakurikuler.anggota.status');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/absensi', [GuruAbsensiEkskulController::class, 'show'])->name('ekstrakurikuler.absensi');
    Route::post('/ekstrakurikuler/{ekstrakurikuler}/absensi', [GuruAbsensiEkskulController::class, 'store'])->name('ekstrakurikuler.absensi.simpan');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/absensi/rekap', [GuruAbsensiEkskulController::class, 'rekap'])->name('ekstrakurikuler.absensi.rekap');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/nilai', [GuruNilaiEkskulController::class, 'show'])->name('ekstrakurikuler.nilai');
    Route::post('/ekstrakurikuler/{ekstrakurikuler}/nilai', [GuruNilaiEkskulController::class, 'store'])->name('ekstrakurikuler.nilai.simpan');
});

Route::prefix('pembina')->name('pembina.')->middleware(['auth', 'role:pembina'])->group(function () {
    Route::get('/', [GuruEkstrakurikulerController::class, 'index'])->name('dashboard');
    Route::get('/ekstrakurikuler', [GuruEkstrakurikulerController::class, 'index'])->name('ekstrakurikuler.index');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/anggota', [GuruEkstrakurikulerController::class, 'anggota'])->name('ekstrakurikuler.anggota');
    Route::patch('/ekstrakurikuler/{ekstrakurikuler}/anggota/{pendaftaranEkskul}/status', [GuruEkstrakurikulerController::class, 'ubahStatus'])->name('ekstrakurikuler.anggota.status');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/absensi', [GuruAbsensiEkskulController::class, 'show'])->name('ekstrakurikuler.absensi');
    Route::post('/ekstrakurikuler/{ekstrakurikuler}/absensi', [GuruAbsensiEkskulController::class, 'store'])->name('ekstrakurikuler.absensi.simpan');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/absensi/rekap', [GuruAbsensiEkskulController::class, 'rekap'])->name('ekstrakurikuler.absensi.rekap');
    Route::get('/ekstrakurikuler/{ekstrakurikuler}/nilai', [GuruNilaiEkskulController::class, 'show'])->name('ekstrakurikuler.nilai');
    Route::post('/ekstrakurikuler/{ekstrakurikuler}/nilai', [GuruNilaiEkskulController::class, 'store'])->name('ekstrakurikuler.nilai.simpan');
});

Route::prefix('jurnalistik')->name('jurnalistik.')->middleware(['auth', 'role:jurnalistik|admin'])->group(function () {
    Route::get('/', JurnalistikDashboardController::class)->name('dashboard');
    Route::resource('beritas', JurnalistikBeritaController::class)->except(['show']);
    Route::patch('beritas/{berita}/publish', [JurnalistikBeritaController::class, 'publish'])->name('beritas.publish');
    Route::resource('kategoris', JurnalistikKategoriController::class)->except(['show']);
    Route::resource('tags', JurnalistikTagController::class)->except(['show']);
    Route::get('komentars', [JurnalistikKomentarController::class, 'index'])->name('komentars.index');
    Route::patch('komentars/{komentar}/approve', [JurnalistikKomentarController::class, 'approve'])->name('komentars.approve');
    Route::patch('komentars/{komentar}/reject', [JurnalistikKomentarController::class, 'reject'])->name('komentars.reject');
    Route::delete('komentars/{komentar}', [JurnalistikKomentarController::class, 'destroy'])->name('komentars.destroy');
    Route::get('media', [JurnalistikMediaController::class, 'index'])->name('media.index');
    Route::post('media', [JurnalistikMediaController::class, 'store'])->name('media.store');
    Route::delete('media', [JurnalistikMediaController::class, 'destroy'])->name('media.destroy');
});

Route::prefix('petugas-ppdb')->name('petugas-ppdb.')->middleware(['auth', 'role:petugas-ppdb'])->group(function () {
    Route::get('/dashboard', PetugasPpdbDashboardController::class)->name('dashboard');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    // Pintu masuk setelah login sekaligus `/admin`. Men'safar ke dashboard
    // milik masing-masing: siswa, orang tua, guru, atau laporan sekolah.
    //
    // Namanya tetap `admin.dashboard` dan tetap hidup di `/admin` karena
    // LoginController memakainya sebagai tujuan `redirect()->intended()`, dan
    // karena menu sidebar sudah menunjuk ke sana.
    Route::get('/', function () {
        $tujuan = RuteBeranda::untuk(request()->user());

        if ($tujuan === 'admin.dashboard') {
            abort_unless(request()->user()->hasRole(['super-admin', 'admin']), 403);

            return app(AdminDashboardController::class)->index();
        }

        return redirect()->route($tujuan);
    })->name('dashboard');

    Route::get('/profil', [App\Http\Controllers\Admin\ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [App\Http\Controllers\Admin\ProfilController::class, 'update'])->name('profil.update');

    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('roles', RoleController::class)->except(['show']);
    Route::resource('menus', MenuController::class)->except(['show']);
    Route::get('calon-siswas/export-diterima', [CalonSiswaController::class, 'exportDiterima'])->name('calon-siswas.export-diterima');
    Route::resource('calon-siswas', CalonSiswaController::class);
    Route::patch('calon-siswas/{calon_siswa}/status', [CalonSiswaController::class, 'updateStatus'])->name('calon-siswas.status');
    Route::patch('calon-siswas/{calon_siswa}/berkas', [CalonSiswaController::class, 'verifyBerkas'])->name('calon-siswas.berkas');
    Route::delete('calon-siswas/sertifikat/{sertifikat}', [CalonSiswaController::class, 'destroySertifikat'])->name('calon-siswas.sertifikat.destroy');
    Route::resource('biaya-pendaftarans', BiayaPendaftaranController::class)->except(['show']);
    Route::resource('pengumumans', PengumumanController::class)->except(['show']);
    Route::resource('brosurs', BrosurController::class)->except(['show']);
    Route::resource('galeris', GaleriController::class)->except(['show']);
    Route::resource('fasilitas', FasilitasController::class)->except(['show'])->parameters(['fasilitas' => 'fasilitas']);
    Route::resource('gelombangs', GelombangController::class)->except(['show']);
    Route::resource('tahun-ajarans', TahunAjaranController::class)->except(['show']);
    Route::resource('jalur-pendaftarans', JalurPendaftaranController::class)->except(['show']);

    Route::resource('kuota-pendaftarans', KuotaPendaftaranController::class)->except(['show']);
    Route::get('gurus/template', [GuruController::class, 'template'])->name('gurus.template');
    Route::post('gurus/import', [GuruController::class, 'import'])->name('gurus.import');
    Route::resource('gurus', GuruController::class)->except(['show']);
    Route::resource('mata-pelajarans', MataPelajaranController::class)->except(['show']);
    Route::resource('ekstrakurikulers', EkstrakurikulerController::class)->except(['show']);
    Route::get('ekstrakurikulers/{ekstrakurikuler}/anggota', [PendaftaranEkskulController::class, 'index'])->name('ekstrakurikulers.anggota.index');
    Route::patch('ekstrakurikulers/{ekstrakurikuler}/anggota/{pendaftaranEkskul}/status', [PendaftaranEkskulController::class, 'ubahStatus'])->name('ekstrakurikulers.anggota.status');
    Route::get('ekstrakurikulers/{ekstrakurikuler}/absensi', [AdminAbsensiEkskulController::class, 'show'])->name('ekstrakurikulers.absensi');
    Route::post('ekstrakurikulers/{ekstrakurikuler}/absensi', [AdminAbsensiEkskulController::class, 'store'])->name('ekstrakurikulers.absensi.simpan');
    Route::get('ekstrakurikulers/{ekstrakurikuler}/absensi/rekap', [AdminAbsensiEkskulController::class, 'rekap'])->name('ekstrakurikulers.absensi.rekap');
    Route::get('ekstrakurikulers/{ekstrakurikuler}/nilai', [NilaiEkskulController::class, 'show'])->name('ekstrakurikulers.nilai');
    Route::post('ekstrakurikulers/{ekstrakurikuler}/nilai', [NilaiEkskulController::class, 'store'])->name('ekstrakurikulers.nilai.simpan');
    Route::resource('kelas', KelasController::class)->except(['show'])->parameters(['kelas' => 'kelas']);
    Route::resource('pengampus', PengampuController::class)->except(['show']);
    Route::post('rombels/{rombel}/pengampus/batch', [RombelController::class, 'storePengampuBatch'])->name('rombels.pengampus.batch');
    Route::get('rombels/salin', [RombelController::class, 'salin'])->name('rombels.salin');
    Route::post('rombels/salin', [RombelController::class, 'prosesSalin'])->name('rombels.salin.proses');
    Route::resource('rombels', RombelController::class);
    Route::resource('materis', MateriController::class);
    Route::get('tugas/rekap', [TugasController::class, 'rekap'])->name('tugas.rekap');
    Route::get('tugas/rekap/excel', [TugasController::class, 'exportExcel'])->name('tugas.rekap.excel');
    Route::get('tugas/rekap/pdf', [TugasController::class, 'exportPdf'])->name('tugas.rekap.pdf');
    Route::resource('tugas', TugasController::class);
    Route::get('tugas/{tuga}/nilai', [TugasController::class, 'nilai'])->name('tugas.nilai');
    Route::post('tugas/{tuga}/nilai', [TugasController::class, 'simpanNilai'])->name('tugas.nilai.simpan');
    Route::get('pembayarans/export/excel', [PembayaranController::class, 'exportExcel'])->name('pembayarans.export.excel');
    Route::get('pembayarans/export/pdf', [PembayaranController::class, 'exportPdf'])->name('pembayarans.export.pdf');
    Route::get('pembayarans/{pembayaran}/kwitansi', [PembayaranController::class, 'kwitansi'])->name('pembayarans.kwitansi');
    Route::resource('pembayarans', PembayaranController::class);
    Route::patch('pembayarans/{pembayaran}/status', [PembayaranController::class, 'updateStatus'])->name('pembayarans.status');
    Route::get('pembayaran-lainnyas/export/excel', [PembayaranLainnyaController::class, 'exportExcel'])->name('pembayaran-lainnyas.export.excel');
    Route::get('pembayaran-lainnyas/export/pdf', [PembayaranLainnyaController::class, 'exportPdf'])->name('pembayaran-lainnyas.export.pdf');
    Route::resource('pembayaran-lainnyas', PembayaranLainnyaController::class);
    Route::patch('pembayaran-lainnyas/{pembayaran_lainnya}/status', [PembayaranLainnyaController::class, 'updateStatus'])->name('pembayaran-lainnyas.status');
    Route::post('pembayarans/{pembayaran}/rencana', [RencanaAngsuranController::class, 'store'])->name('rencana.store');
    Route::patch('rencana-angsuran/{rencana}/batal', [RencanaAngsuranController::class, 'batal'])->name('rencana.batal');
    Route::patch('detail-angsuran/{detail}/denda', [RencanaAngsuranController::class, 'updateDenda'])->name('rencana.denda');
    Route::get('profil-sekolah', [ProfilSekolahController::class, 'edit'])->name('profil-sekolah.edit');
    Route::put('profil-sekolah', [ProfilSekolahController::class, 'update'])->name('profil-sekolah.update');
    Route::get('tahun-ajaran-baru', [TahunAjaranBaruController::class, 'index'])->name('tahun-ajaran-baru.index');
    Route::post('tahun-ajaran-baru/proses', [TahunAjaranBaruController::class, 'proses'])->name('tahun-ajaran-baru.proses');

    // Menu "Kenaikan Kelas" sudah dilebur ke wizard "Tahun Ajaran Baru". URL lama
    // tetap dibuat redirect supaya bookmark dan tautan lama tidak jadi 404.
    //
    // Sengaja TIDAK ada `kenaikan.proses` lagi. Endpoint lama hanya memanggil
    // ProsesKenaikanAction tanpa menyalin rombel dan tanpa cek kelas tujuan
    // punya rombel, jadi itulah jalur yang bisa membuat siswa menunjuk kelas
    // tanpa rombel. Form lama yang masih ter-cache akan berhenti di 405/404,
    // dan itu memang jawaban yang benar — jalankan ulang dari wizard.
    Route::get('kenaikan-kelas', function (Request $request) {
        return redirect()->route('admin.tahun-ajaran-baru.index', array_filter([
            'tahun_asal_id' => $request->integer('tahun_asal_id') ?: null,
            'tahun_tujuan_id' => $request->integer('tahun_tujuan_id') ?: null,
        ]));
    })->name('kenaikan.index');
    Route::get('riwayat-kelas', [RiwayatKelasController::class, 'index'])->name('riwayat-kelas.index');
    Route::get('riwayat-kelas/{siswa}', [RiwayatKelasController::class, 'show'])->name('riwayat-kelas.show');
    Route::post('riwayat-kelas/{siswa}', [RiwayatKelasController::class, 'store'])->name('riwayat-kelas.store');
    Route::put('riwayat-kelas/{riwayatKelas}', [RiwayatKelasController::class, 'update'])->name('riwayat-kelas.update');
    Route::delete('riwayat-kelas/{riwayatKelas}', [RiwayatKelasController::class, 'destroy'])->name('riwayat-kelas.destroy');
    Route::get('siswas/template', [SiswaController::class, 'template'])->name('siswas.template');
    Route::post('siswas/import', [SiswaController::class, 'import'])->name('siswas.import');
    Route::get('siswas/{siswa}/kartu', [SiswaController::class, 'kartu'])->name('siswas.kartu');
    Route::get('siswas/kartu/massal', [SiswaController::class, 'kartuMassal'])->name('siswas.kartu.massal');
    Route::resource('siswas', SiswaController::class);
    Route::get('siswas/{siswa}/riwayat', [RiwayatSiswaController::class, 'show'])->name('siswas.riwayat');
    Route::get('absensis', [AbsensiController::class, 'index'])->name('absensis.index');
    Route::post('absensis/batch', [AbsensiController::class, 'storeBatch'])->name('absensis.batch');
    Route::post('absensis/{absensi}/bukti', [AbsensiController::class, 'storeBukti'])->name('absensis.bukti');
    Route::get('absensis/impor/template', [AbsensiController::class, 'importTemplate'])->name('absensis.impor.template');
    Route::post('absensis/impor', [AbsensiController::class, 'import'])->name('absensis.impor');
    Route::get('absensis/rekap', [AbsensiController::class, 'rekap'])->name('absensis.rekap');
    Route::get('absensis/rekap/excel', [AbsensiController::class, 'exportExcel'])->name('absensis.rekap.excel');
    Route::get('absensis/rekap/pdf', [AbsensiController::class, 'exportPdf'])->name('absensis.rekap.pdf');
    Route::get('pengaturans', [PengaturanController::class, 'index'])->name('pengaturans.index');
    Route::put('pengaturans', [PengaturanController::class, 'update'])->name('pengaturans.update');
    Route::get('whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::get('whatsapp/qr', [WhatsappController::class, 'qr'])->name('whatsapp.qr');
    Route::get('whatsapp/status', [WhatsappController::class, 'status'])->name('whatsapp.status');
    Route::post('whatsapp/disconnect', [WhatsappController::class, 'disconnect'])->name('whatsapp.disconnect');
    Route::post('pengaturans/reset', [PengaturanController::class, 'reset'])->name('pengaturans.reset');

    Route::prefix('cbt')->name('cbt.')->group(function () {
        Route::resource('banks', QuestionBankController::class);
        Route::post('banks/{bank}/questions', [QuestionBankQuestionController::class, 'store'])->name('banks.questions.store');
        Route::delete('banks/questions/{question}', [QuestionBankQuestionController::class, 'destroy'])->name('banks.questions.destroy');
        Route::post('exams/{exam}/banks/{bank}/import', [CbtExamController::class, 'importFromBank'])->name('exams.banks.import');
        Route::resource('exams', CbtExamController::class);
        Route::post('exams/{exam}/tokens', [CbtTokenController::class, 'store'])->name('exams.tokens.store');
        Route::delete('tokens/{token}', [CbtTokenController::class, 'destroy'])->name('tokens.destroy');
        Route::post('exams/{exam}/questions', [CbtQuestionController::class, 'store'])->name('exams.questions.store');
        Route::get('import/template-soal', [SoalImportController::class, 'template'])->name('import.template');
        Route::post('exams/{exam}/import', [SoalImportController::class, 'unggah'])->name('import.unggah');
        Route::get('exams/{exam}/import/{token}', [SoalImportController::class, 'review'])->name('import.review');
        Route::post('exams/{exam}/import/{token}', [SoalImportController::class, 'simpan'])->name('import.simpan');
        Route::get('import/{token}/gambar/{berkas}', SoalImportPreviewController::class)->name('import.gambar');
        Route::delete('questions/{question}', [CbtQuestionController::class, 'destroy'])->name('questions.destroy');
        Route::get('questions/{question}/image', CbtQuestionImageController::class)->name('questions.image');
        Route::get('exams/{exam}/monitoring', [CbtMonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('exams/{exam}/monitoring/data', [CbtMonitoringController::class, 'data'])->name('monitoring.data');
        Route::post('exams/{exam}/sessions/{session}/force', [CbtMonitoringController::class, 'force'])->name('sessions.force');
        Route::get('exams/{exam}/violations.csv', [CbtMonitoringController::class, 'violationsCsv'])->name('violations.csv');
        Route::get('exams/{exam}/results', [ExamResultController::class, 'index'])->name('results.index');
        Route::get('exams/{exam}/results.csv', [ExamResultController::class, 'export'])->name('results.export');
        Route::post('answers/{answer}/nilai', [ExamAnswerController::class, 'update'])->name('answers.nilai');
    });
});
