    {{-- Tab navigasi area siswa. $tabAktif: dashboard|pendaftaran|profil|kelas|riwayat|absensi|absen|materi|tugas|ekstrakurikuler --}}
    <div class="d-flex gap-2 flex-wrap mb-3">
        @php
            $tabs = [
                'dashboard' => ['label' => 'Dashboard', 'route' => 'siswa.dashboard', 'icon' => 'fa-solid fa-th-large'],
                'pendaftaran' => ['label' => 'Pendaftaran', 'route' => 'siswa.pendaftaran', 'icon' => 'fa-solid fa-file-lines'],
                'profil' => ['label' => 'Profil Saya', 'route' => 'siswa.profil', 'icon' => 'fa-solid fa-circle-user'],
            'kelas' => ['label' => 'Riwayat Kelas', 'route' => 'siswa.kelas', 'icon' => 'fa-solid fa-school-flag'],
            'riwayat' => ['label' => 'Riwayat Saya', 'route' => 'siswa.riwayat', 'icon' => 'fa-solid fa-timeline'],
            'absensi' => ['label' => 'Absensi Saya', 'route' => 'siswa.absensi', 'icon' => 'fa-solid fa-clipboard-check'],
            'kartu' => ['label' => 'Kartu Absensi', 'route' => 'siswa.kartu', 'icon' => 'fa-solid fa-id-card'],
            'materi' => ['label' => 'Materi', 'route' => 'siswa.materi.index', 'icon' => 'fa-solid fa-book-open-reader'],
            'tugas' => ['label' => 'Tugas', 'route' => 'siswa.tugas.index', 'icon' => 'fa-solid fa-clipboard-question'],
            'ekstrakurikuler' => ['label' => 'Ekstrakurikuler', 'route' => 'siswa.ekstrakurikuler.index', 'icon' => 'fa-solid fa-futbol'],
        ];
    @endphp
    @foreach($tabs as $key => $tab)
        <a href="{{ route($tab['route']) }}" @if($key === 'kartu') target="_blank" @endif class="btn btn-sm {{ ($tabAktif ?? '') === $key ? 'btn-primary' : 'btn-nexus-outline' }}"><i class="{{ $tab['icon'] }}"></i> {{ $tab['label'] }}</a>
    @endforeach
</div>
