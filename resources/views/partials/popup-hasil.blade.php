{{-- partials/popup-hasil.blade.php — popup hasil aksi beranimasi, terbuka sekali dari flash session 'popup' (diikutkan partials.sidebar, jadi berlaku di semua halaman).
     Controller: ->with('popup', ['judul' => '...', 'pesan' => '...', 'nada' => 'sukses'|'hapus'|'gagal', 'tombol' => 'opsional']).
     sukses: lingkaran & centang tergambar, cincin berdenyut, serpihan warna memancar.
     hapus (hapus data, nonaktifkan akun): tanda minus merah tergambar, ikon bergoyang, serpihan merah.
     gagal (ditolak sistem): silang merah tergambar dua goresan, kartu menggeleng, dua cincin merah berdenyut, tanpa serpihan.
     'ke' => url: menutup popup pindah ke url itu (dipakai errors/minimal). Gaya .pl-sukses di pulih.css. --}}
@php
    $nada ??= 'sukses';
    $warna = match ($nada) {
        'hapus' => ['var(--danger)', 'var(--secondary-300)', 'var(--neutral-400)'],
        'gagal' => [],
        default => ['var(--primary-700)', 'var(--primary-400)', 'var(--tertiary-500)', 'var(--secondary-300)'],
    };
    $goresan = match ($nada) {
        'hapus' => ['M8 12h8'],
        'gagal' => ['m8.5 8.5 7 7', 'm15.5 8.5-7 7'],
        default => ['m7.5 12.5 3 3 6-6'],
    };
@endphp
<dialog id="popup-hasil" @class(['pl-dialog pl-sukses', "pl-sukses--$nada" => $nada !== 'sukses']) @if ($nada === 'gagal') role="alertdialog" @endif aria-labelledby="popup-hasil-judul" aria-describedby="popup-hasil-pesan" data-ke="{{ $ke ?? '' }}">
    <div class="pl-dialog__body">
        <span class="pl-sukses__ikon" aria-hidden="true">
            @foreach ($warna ? range(0, 11) : [] as $i)
                @php $sudut = deg2rad($i * 30); @endphp
                <i class="pl-sukses__serpih" style="--x: {{ round(cos($sudut) * 4.5, 2) }}rem; --y: {{ round(sin($sudut) * 4.5, 2) }}rem; --r: {{ $i * 75 }}deg; --w: {{ $warna[$i % count($warna)] }}"></i>
            @endforeach
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/>@foreach ($goresan as $d)<path d="{{ $d }}"/>@endforeach</svg>
        </span>
        <div>
            <h2 id="popup-hasil-judul" class="pl-dialog__title">{{ $judul }}</h2>
            <p id="popup-hasil-pesan" class="pl-dialog__text">{{ $pesan }}</p>
        </div>
        <div class="pl-dialog__actions">
            <button type="button" class="pl-btn pl-btn-primary" data-tutup autofocus>{{ $tombol ?? 'Oke, mengerti' }}</button>
        </div>
    </div>
</dialog>
<script>
    (() => {
        const popup = document.getElementById('popup-hasil');
        popup.showModal();
        popup.querySelector('[data-tutup]').addEventListener('click', () => popup.close());
        popup.addEventListener('click', (e) => { if (e.target === popup) { popup.close(); } });
        popup.addEventListener('close', () => { if (popup.dataset.ke) { location.replace(popup.dataset.ke); } });
    })();
</script>
