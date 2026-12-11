{{-- Tab navigasi area pembina (pelatih luar). $tabAktif: ekstrakurikuler --}}
<div class="d-flex gap-2 flex-wrap mb-3">
    <a href="{{ route('pembina.ekstrakurikuler.index') }}" class="btn btn-sm {{ ($tabAktif ?? '') === 'ekstrakurikuler' ? 'btn-primary' : 'btn-nexus-outline' }}"><i class="fa-solid fa-futbol"></i> Ekstrakurikuler Saya</a>
</div>
