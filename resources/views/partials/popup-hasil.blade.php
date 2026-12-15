{{-- partials/popup-hasil.blade.php — popup hasil aksi beranimasi, terbuka sekali dari flash session 'popup' (diikutkan partials.sidebar, jadi berlaku di semua halaman).
     Controller: ->with('popup', ['judul' => '...', 'pesan' => '...', 'nada' => 'sukses'|'hapus', 'tombol' => 'opsional']).
     sukses: lingkaran & centang tergambar, cincin berdenyut, serpihan warna memancar.
     hapus (hapus data, nonaktifkan akun): tanda minus merah tergambar, ikon bergoyang, serpihan merah. Gaya .pl-sukses di pulih.css. --}}
@php
    $hapus = ($nada ?? 'sukses') === 'hapus';
    $warna = $hapus ? ['var(--danger)', 'var(--secondary-300)', 'var(--neutral-400)'] : ['var(--primary-700)', 'var(--primary-400)', 'var(--tertiary-500)', 'var(--secondary-300)'];
@endphp
<dialog id="popup-hasil" @class(['pl-dialog pl-sukses', 'pl-sukses--hapus' => $hapus]) aria-labelledby="popup-hasil-judul" aria-describedby="popup-hasil-pesan">
    <div class="pl-dialog__body">
        <span class="pl-sukses__ikon" aria-hidden="true">
            @foreach (range(0, 11) as $i)
                @php $sudut = deg2rad($i * 30); @endphp
                <i class="pl-sukses__serpih" style="--x: {{ round(cos($sudut) * 4.5, 2) }}rem; --y: {{ round(sin($sudut) * 4.5, 2) }}rem; --r: {{ $i * 75 }}deg; --w: {{ $warna[$i % count($warna)] }}"></i>
            @endforeach
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="{{ $hapus ? 'M8 12h8' : 'm7.5 12.5 3 3 6-6' }}"/></svg>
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
    })();
</script>
