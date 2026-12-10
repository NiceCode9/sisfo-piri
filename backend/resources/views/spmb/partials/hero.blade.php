@php
    /*
     * Angka di bawah memakai data nyata: tahun ajaran aktif, jumlah siswa dan
     * guru aktif, usia sekolah, serta akreditasi dari profil. Kalau belum ada
     * isinya, barisnya tidak ditampilkan (R-17).
     */
    $tahunAjaran = $tahunAjaranAktif?->nama_tahun_ajaran;
    $status = $statusPendaftaran;
    $tahunBerdiri = $profileSekolah?->tahun_berdiri;

    $stats = array_values(array_filter([
        $jumlahSiswaAktif > 0 ? ['nilai' => $jumlahSiswaAktif, 'label' => 'Siswa aktif', 'hitung' => true] : null,
        $jumlahGuruAktif > 0 ? ['nilai' => $jumlahGuruAktif, 'label' => 'Guru aktif', 'hitung' => true] : null,
        $lamaBerdiri ? ['nilai' => $lamaBerdiri, 'label' => 'Usia sekolah', 'hitung' => true] : null,
        $profileSekolah?->akreditasi_bersih ? ['nilai' => 'Terakreditasi '.$profileSekolah->akreditasi_bersih, 'label' => 'Akreditasi', 'hitung' => false] : null,
    ]));
@endphp

<section id="beranda" class="relative bg-primary-900 text-white">

    {{-- Satu motif besar di pojok kanan. Bentuknya sama dengan motif kecil di
         bawah dan di section lain, hanya diperbesar. --}}
    <svg aria-hidden="true"
         class="pointer-events-none absolute -top-10 right-[-3rem] hidden h-[26rem] w-[26rem] text-primary-700/30 lg:block"
         fill="none" stroke="currentColor" stroke-width="0.6" viewBox="0 0 24 24">
        <rect x="4.5" y="4.5" width="15" height="15" />
        <rect x="4.5" y="4.5" width="15" height="15" transform="rotate(45 12 12)" />
        <rect x="2.5" y="2.5" width="19" height="19" transform="rotate(22.5 12 12)" />
    </svg>

    <div class="relative mx-auto max-w-6xl px-5 pt-28 pb-16 sm:px-6 sm:pt-36 sm:pb-24">
        <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">

            {{-- Kolom teks. Satu baris identitas, satu headline, satu garis,
                 dan satu tombol utama. Tidak ada kartu yang melayang. --}}
            <div>
                <div class="motif-rule mb-8 max-w-[10rem]">
                    <svg class="motif-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <rect x="4.5" y="4.5" width="15" height="15" />
                        <rect x="4.5" y="4.5" width="15" height="15" transform="rotate(45 12 12)" />
                    </svg>
                </div>

                <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm font-semibold text-primary-200">
                    <span>Penerimaan Murid Baru {{ $tahunAjaran ?? 'Tahun Ajaran berjalan' }}</span>
                    @if ($status?->tampilkanBadge())
                        @php
                            $badgeStyle = match ($status->state) {
                                \App\Support\StatusPendaftaran::BUKA => 'bg-secondary-400 text-primary-900',
                                \App\Support\StatusPendaftaran::BELUM => 'bg-white/15 text-white',
                                default => 'bg-white/10 text-white/90',
                            };
                            $badgeDot = $status->state === \App\Support\StatusPendaftaran::BUKA ? 'bg-primary-900' : null;
                        @endphp
                        <span class="inline-flex min-h-8 items-center gap-2 rounded-md px-3 py-1 text-xs font-semibold {{ $badgeStyle }}">
                            @if ($badgeDot)<span aria-hidden="true" class="h-2 w-2 rounded-full {{ $badgeDot }}"></span>@endif
                            {{ $status->teksBadge() }}
                        </span>
                    @endif
                </p>

                <h1 class="mt-6 max-w-2xl text-balance font-display text-4xl font-extrabold leading-[1.1] tracking-tight sm:text-5xl lg:text-6xl">
                    Sekolah para <span class="text-secondary-300">juara</span>,<br class="hidden sm:block" />
                    @if ($tahunBerdiri)
                        sejak {{ $tahunBerdiri }}.
                    @else
                        sejak awal berdiri.
                    @endif
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-primary-100 sm:text-lg">
                    Bergabunglah dalam Penerimaan Murid Baru
                    @if ($tahunAjaran)
                        Tahun Ajaran <span class="font-semibold">{{ $tahunAjaran }}</span>
                    @endif.
                    Raih prestasi, kembangkan bakatmu, dan ciptakan masa depan cerah!
                </p>

                <div class="mt-6 h-1 w-20 rounded-full bg-secondary-500" aria-hidden="true"></div>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('spmb.pendaftaran') . '#form-pendaftaran' }}"
                       class="btn btn-accent w-full sm:w-auto">
                        Isi formulir pendaftaran
                    </a>
                    <a href="#alur" class="btn btn-quiet-light w-full sm:w-auto">
                        Lihat persyaratan
                    </a>
                </div>
            </div>

            {{-- Satu foto sekolah sebagai pusat perhatian visual. Bingkai
                 sudut memakai oranye bakar supaya foto terbaca sebagai
                 milik sekolah, bukan gambar stok. --}}
            <div class="bingkai mx-auto w-full max-w-xl border border-primary-700">
                <img src="/images/sekolah/gedung-960w.jpg"
                     srcset="/images/sekolah/gedung-480w.jpg 480w,
                             /images/sekolah/gedung-960w.jpg 960w,
                             /images/sekolah/gedung-1600w.jpg 1600w"
                     sizes="(min-width: 1024px) 560px, 100vw"
                     width="1600" height="900"
                     alt="Gedung dan lapangan {{ $namaSekolah ?? 'sekolah' }}"
                     class="block w-full rounded-lg object-cover"
                     loading="eager" fetchpriority="high" decoding="async">
            </div>
        </div>

        {{-- Stat menjadi satu garis di bawah, bukan tiga kartu besar. --}}
        @if ($stats)
            <dl class="mt-14 grid max-w-4xl grid-cols-2 gap-6 border-t border-primary-700 pt-8 sm:grid-cols-4">
                @foreach ($stats as $stat)
                    <div>
                        <dt class="text-sm text-primary-200">{{ $stat['label'] }}</dt>
                        <dd class="tabular mt-1 font-display text-3xl font-extrabold text-secondary-300 sm:text-4xl"
                            @if ($stat['hitung']) data-hitung="{{ $stat['nilai'] }}" @endif>
                            {{ $stat['nilai'] }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
