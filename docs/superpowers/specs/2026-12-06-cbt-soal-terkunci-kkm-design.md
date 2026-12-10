# Desain: Kunci Soal CBT + KKM

**Tanggal:** 2026-12-06
**Status:** Disetujui

## Tujuan

1. Soal ujian CBT tidak bisa lagi diubah setelah ujian diterbitkan atau sudah
   dikerjakan siswa.
2. Nilai CBT memakai KKM mata pelajaran, sama seperti nilai tugas.

## 1. Kunci soal

### Aturan

Satu gerbang di model:

```php
Exam::soalTerkunci(): bool
// true jika status !== 'draft' ATAU sudah ada sesi siswa
```

Status `published` dan `archived` mengunci soal. Sesi yang sudah ada juga
mengunci, termasuk data lama yang statusnya masih `draft`.

### Backend

Semua jalur mutasi soal ditolak dengan pesan `Exam::SOAL_TERKUNCI`:

- `ExamQuestionController@store`
- `ExamQuestionController@destroy`
- `ExamController@importFromBank`
- `SoalImportController@unggah`
- `SoalImportController@simpan`

Escape hatch: guru boleh mengembalikan status ke `draft` lewat Edit Ujian
**hanya jika belum ada sesi**. `ExamController@update` menolak transisi ke
`draft` bila `sessions()->exists()`.

Tidak ada migrasi.

### Tampilan

- Halaman detail ujian: form tambah soal, tombol hapus, salin bank, dan impor
  Excel disembunyikan saat terkunci. Muncul satu pemberitahuan yang menjelaskan
  alasan dan jalan keluarnya. Token dan hasil tetap bisa diakses.
- Form edit: opsi `Draf` dinonaktifkan bila ujian sudah punya sesi, disertai
  catatan.

## 2. KKM CBT

### Aturan

```
tuntas = skor !== null && skor >= kkm
```

Nilai sama dengan KKM dianggap tuntas, sama seperti badge tugas. Sesi yang
masih menunggu koreksi tidak diberi status. Untuk rantai remedial, skor terbaik
yang sudah dipakai `RiwayatSiswa::rekapCbt()` yang menentukan.

KKM dibaca dari `exam.mataPelajaran.kkm`. Kolomnya non-null dengan default 75.

### Data

- `RiwayatSiswa::rekapCbt`: tambah `kkm` dan `tuntas` per baris.
- `Siswa\DashboardController::nilaiCbtTerakhir`: teruskan `kkm` dan `tuntas`.
- `Ortu\DashboardController::nilaiCbtTerakhir`: eager load
  `exam.mataPelajaran`, tambah `kkm` dan `tuntas`.

### Tampilan

- Hasil guru: badge **Di bawah KKM** di sel skor, dan KKM mapel di subjudul.
- Riwayat terpadu (siswa/ortu/admin): badge di samping skor.
- Dashboard siswa dan ortu: badge pada nilai CBT terakhir.
- CSV hasil: kolom **Ketuntasan** berisi `Tuntas`, `Belum tuntas`, atau kosong
  untuk sesi yang belum final.

## Di luar cakupan

- Remedial otomatis berdasarkan KKM.
- Snapshot/versioning soal per sesi.
- Mengunci perubahan rombel/mapel setelah ada sesi.
- Menyimpan riwayat perubahan KKM.
