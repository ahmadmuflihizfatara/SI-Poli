<?php

namespace Tests\Feature;

use App\Models\Keluhan;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\RiwayatKontrol;
use App\Models\Taruna;
use App\Models\User;
use Database\Seeders\PegawaiSeeder;
use Database\Seeders\TarunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LaporanKesehatanTest extends TestCase
{
    use RefreshDatabase;

    /** Tanda vital wajib di formulir catat kontrol. */
    private const VITAL = ['sistolik' => 120, 'diastolik' => 80, 'suhu' => 37, 'nadi' => 80];

    public function test_kontrol_terlambat_ditandai_dan_keluhan_terbaru_paling_atas(): void
    {
        $this->seed(TarunaSeeder::class);
        $dasar = ['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Istirahat', 'status' => 'Ringan'];
        Keluhan::create($dasar + ['keluhan' => 'Kontrol minggu depan', 'tanggal_kontrol_selanjutnya' => today()->addWeek()]);
        Keluhan::create($dasar + ['keluhan' => 'Kontrol bulan lalu', 'tanggal_kontrol_selanjutnya' => today()->subDays(29)]);
        Keluhan::create($dasar + ['keluhan' => 'Kontrol hari ini', 'tanggal_kontrol_selanjutnya' => today()]);

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.index'))->assertOk()
            ->assertSeeInOrder(['Kontrol hari ini', 'Hari ini', 'Kontrol bulan lalu', 'Terlambat 29 hari'])
            ->assertSee('Kontrol minggu depan')
            ->assertDontSee('title="Kontrol bulan lalu"', false);
    }

    public function test_nama_obat_dan_aturan_pakai_yang_sering_dipakai_muncul_sebagai_saran_isian(): void
    {
        $taruna = Taruna::create(['nama' => 'Uji Obat']);
        foreach (["Paracetamol · 3x1\nAntasida", 'paracetamol · 3x1 · Sesudah makan', 'Paracetamol', 'Ambroxol'] as $terapi) {
            Keluhan::create(['taruna_id' => $taruna->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => $terapi, 'status' => 'Ringan']);
        }

        // terbanyak dulu (seri: yang terbaru dulu), huruf besar/kecil digabung dengan ejaan yang paling sering; aturan pakai tidak ikut
        $this->assertSame(['Paracetamol' => 3, 'Ambroxol' => 1, 'Antasida' => 1], Keluhan::obatSering());
        $this->assertSame(['3x1' => 2], Keluhan::obatSering('aturan'));

        $this->actingAs(User::factory()->create(['role' => 'perawat']))->get(route('laporan-kesehatan.create'))->assertOk()
            ->assertSee('id="saran-obat" role="listbox"', false)->assertSee('data-nama="Paracetamol"', false)->assertSee('Dicatat 3×')
            ->assertSee('data-saran-obat', false)
            ->assertSee('id="saran-aturan" role="listbox"', false)->assertSee('data-nama="3x1"', false)->assertSee('aria-controls="saran-aturan"', false);
    }

    public function test_formulir_keluhan_baru_dibuka_berjenjang_dengan_tanda_vital_lanjutan_tertutup(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create())->from(route('laporan-kesehatan.create'));

        $this->get(route('laporan-kesehatan.create'))->assertOk()
            ->assertSeeInOrder(['data-bagian="umum" data-tahap="1" >', 'data-bagian="kondisi" data-tahap="2" hidden>', 'id="suhu"', '<details class="pl-lanjutan" onchange="this.open = true" >', 'id="saturasi"', 'name="skala_nyeri"', '</details>',
                'data-bagian="keluhan" data-tahap="2" hidden>', 'data-bagian="lanjut" data-tahap="3" hidden>', 'hidden disabled'], false);

        // gagal validasi: semua bagian tampil dan toggle terbuka supaya isian yang salah terlihat
        $this->followingRedirects()->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['saturasi' => 20]))
            ->assertSee('<details class="pl-lanjutan" onchange="this.open = true" open>', false)->assertDontSee('data-tahap="2" hidden>', false)->assertDontSee('data-tahap="3" hidden>', false)->assertDontSee('hidden disabled', false);
    }

    public function test_pasien_sembuh_tidak_dianggap_terlambat(): void
    {
        $this->seed(TarunaSeeder::class);
        Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Istirahat', 'status' => 'Ringan',
            'keluhan' => 'Sudah pulih', 'tanggal_kontrol_selanjutnya' => today()->subDays(3), 'status_pemulihan' => 'Sembuh',
        ]);

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.index'))->assertOk()
            ->assertSee('Sudah pulih')->assertDontSee('Terlambat 3 hari');
    }

    public function test_popup_ringkas_memuat_info_taruna_dan_aksi_sesuai_izin(): void
    {
        $this->seed(TarunaSeeder::class);
        $taruna = Taruna::first();
        $keluhan = Keluhan::create([
            'taruna_id' => $taruna->id, 'tanggal_awal' => today(), 'terapi' => 'Kompres', 'status' => 'Sedang',
            'keluhan' => 'Keseleo', 'tanggal_kontrol_selanjutnya' => today()->addDay(),
        ]);
        $info = fn ($res) => json_decode(html_entity_decode(str($res->getContent())->match('/data-info="([^"]+)"/')), true);

        $admin = User::factory()->create(['role' => 'admin']);
        $data = $info($this->actingAs($admin)->get(route('laporan-kesehatan.index'))->assertOk()->assertSee('id="lk-pop"', false));
        $this->assertSame([$taruna->kamar, 'Keseleo', 'Kompres'], [$data['kamar'], $data['keluhan'], $data['terapi']]);
        $this->assertSame(route('laporan-kesehatan.toggle-sembuh', $keluhan), $data['sembuh']);
        $this->assertSame(route('laporan-kesehatan.show', $keluhan).'#catat-kontrol', $data['edit']);
        $this->assertSame(route('laporan-kesehatan.show', $keluhan).'#ubah-keparahan', $data['keparahan']);

        $keluhan->update(['status_pemulihan' => 'Sembuh']);
        $data = $info($this->actingAs($admin)->get(route('laporan-kesehatan.index')));
        $this->assertNull($data['sembuh']);
        $this->assertNull($data['keparahan']);
        $this->assertSame('Sudah sembuh', $data['alasan']);
    }

    public function test_toolbar_punya_cari_npm_filter_ganda_reset_dan_konfirmasi_sembuh(): void
    {
        $this->seed(TarunaSeeder::class);
        $taruna = Taruna::first();
        Keluhan::create([
            'taruna_id' => $taruna->id, 'tanggal_awal' => today(), 'terapi' => 'Obat', 'status' => 'Berat',
            'keluhan' => 'Demam', 'tanggal_kontrol_selanjutnya' => today()->subDay(),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('laporan-kesehatan.index'))->assertOk()
            ->assertSee('placeholder="Cari nama atau NPM"', false)
            ->assertSee('data-npm="'.$taruna->npm.'"', false)
            ->assertSee('data-kontrol="terlambat"', false)
            ->assertSee('name="saring-status"', false)
            ->assertSee('name="saring-tingkat"', false)
            ->assertSee('id="reset-saring"', false)
            ->assertSee('id="konfirmasi-sembuh"', false)
            ->assertDontSee('<select', false);
    }

    public function test_keluhan_taruna_yang_sama_selalu_bersusun(): void
    {
        $this->seed(TarunaSeeder::class);
        [$a, $b] = Taruna::take(2)->get();
        $dasar = ['tanggal_awal' => today(), 'terapi' => 'Obat', 'status' => 'Ringan'];
        Keluhan::create($dasar + ['taruna_id' => $a->id, 'keluhan' => 'A dekat', 'tanggal_kontrol_selanjutnya' => today()->addDay()]);
        Keluhan::create($dasar + ['taruna_id' => $b->id, 'keluhan' => 'B tengah', 'tanggal_kontrol_selanjutnya' => today()->addDays(5)]);
        Keluhan::create($dasar + ['taruna_id' => $a->id, 'keluhan' => 'A jauh', 'tanggal_kontrol_selanjutnya' => today()->addDays(10)]);

        // tanpa pengelompokan urutannya A jauh, B tengah, A dekat (terbaru dulu)
        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.index'))->assertOk()
            ->assertSeeInOrder(['A jauh', 'A dekat', 'B tengah']);
    }

    public function test_tambah_keluhan_menyimpan_waktu_laporan_obat_terstruktur_dan_pemeriksa(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $this->travelTo(now()->setDate(2026, 10, 31)->setTime(15, 0));
        $perawat = User::factory()->create(['name' => 'Akun Pencatat']);
        $pemeriksa = Pegawai::where('jabatan', 'Perawat')->first();

        $this->actingAs($perawat)->post(route('laporan-kesehatan.store'), [
            'taruna_id' => Taruna::first()->id, 'pemeriksa_id' => $pemeriksa->id, 'waktu_laporan' => '2026-10-30T07:45',
            'sistolik' => 120, 'diastolik' => 80, 'suhu' => 38, 'nadi' => 90, 'keluhan' => 'Demam', 'status' => 'Berat',
            'obat' => [
                ['nama' => 'Paracetamol 500 mg', 'aturan' => '3×1 sesudah makan'],
                ['nama' => 'Vitamin C', 'aturan' => ''],
            ],
            'tanggal_kontrol_selanjutnya' => '2026-10-31', 'keterangan' => 'Taruna kelelahan sehabis latihan',
        ])->assertRedirect(route('laporan-kesehatan.index'));

        $this->get(route('laporan-kesehatan.create'))->assertOk()->assertSee('name="keterangan"', false);
        $keluhan = Keluhan::sole();
        $this->assertSame('Taruna kelelahan sehabis latihan', $keluhan->keterangan);
        $this->assertSame("Paracetamol 500 mg · 3×1 sesudah makan\nVitamin C", $keluhan->terapi);
        $this->assertSame(['2026-10-30', '2026-10-30 07:45'], [$keluhan->tanggal_awal->toDateString(), $keluhan->waktu_laporan->format('Y-m-d H:i')]);

        $kontrolAwal = $keluhan->riwayatKontrol()->sole();
        // pemeriksa dipilih di formulir, akun yang menambahkan tetap tercatat sebagai pembuat
        $this->assertSame([$pemeriksa->id, $pemeriksa->id, $perawat->id], [$keluhan->pemeriksa_id, $kontrolAwal->pemeriksa_id, $keluhan->created_by]);
        $this->assertSame(['2026-10-30 07:45', 'Demam', '120/80', $keluhan->terapi], [$kontrolAwal->created_at->format('Y-m-d H:i'), $kontrolAwal->hasil_kontrol, $kontrolAwal->tekanan_darah, $kontrolAwal->terapi]);

        $this->get(route('laporan-kesehatan.index'))->assertSeeInOrder(['Pegawai pemeriksa', $pemeriksa->nama]);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSeeInOrder(['Dalam perawatan', 'Identitas', 'Data Klinis', '30 Okt 2026, 07.45', 'Berat', '31 Okt 2026', 'Hari ini', $pemeriksa->nama])
            ->assertSeeInOrder(['<th scope="col">Terapi/Obat</th>', '<th scope="col">Aturan Pakai</th>', '<td>Paracetamol 500 mg</td>', '<td>3×1 sesudah makan</td>', '<td>Vitamin C</td>', '<td>-</td>'], false)
            ->assertDontSee('name="obat[0][dosis]"', false)
            ->assertDontSee('name="obat[0][durasi]"', false)
            ->assertSee('Nyatakan '.Taruna::first()->nama.' sembuh?')
            ->assertSee('Catat Kontrol')
            ->assertSee('id="catat-kontrol"', false);
    }

    public function test_catat_kontrol_dari_popup_mencatat_pemeriksa_dan_waktu_laporan(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $dokter = Pegawai::where('jabatan', 'Dokter')->first();
        $this->travelTo(now()->setDate(2026, 10, 31)->setTime(9, 15));
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Paracetamol', 'status' => 'Ringan',
            'keluhan' => 'Demam', 'tanggal_kontrol_selanjutnya' => today(),
        ]);
        $perawat = User::factory()->create(['name' => 'Sinta Perawat']);

        $this->actingAs($perawat)->post(route('laporan-kesehatan.kontrol.update', $keluhan), [
            'hasil_pemeriksaan' => 'Suhu normal', 'pemeriksa_id' => $dokter->id, 'obat' => [['nama' => 'Paracetamol', 'aturan' => 'Bila demam']], 'perlu_rujukan' => '0',
            'tanggal_kontrol_selanjutnya' => '2026-11-02', 'sistolik' => 118, 'diastolik' => 76, 'suhu' => 37.8, 'nadi' => 88, 'saturasi' => 98, 'skala_nyeri' => 3,
        ])->assertRedirect(route('laporan-kesehatan.show', $keluhan));

        $kontrol = $keluhan->riwayatKontrol()->sole();
        $this->assertSame([$perawat->id, $dokter->id], [$kontrol->created_by, $kontrol->pemeriksa_id]);
        $this->assertSame('Paracetamol · Bila demam', $keluhan->fresh()->terapi);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSeeInOrder(['Waktu Laporan', 'Pegawai Pemeriksa', '31 Okt 2026', '09.15', 'Suhu normal', $dokter->nama])
            // popup detail baris memuat semua isian saat catat kontrol, termasuk kondisi kesehatan
            ->assertSeeInOrder(['data-detail-kontrol="detail-kontrol-'.$kontrol->id.'"', 'id="detail-kontrol-'.$kontrol->id.'"', 'Kondisi Kesehatan', '118/76', '37,8', '88', '98', '3',
                'Suhu normal', 'Paracetamol', 'Bila demam', 'Tidak dirujuk', '2 Nov 2026'], false);
        $this->assertSame(['118/76', '37.8', 88, 98, null, 3, 'Paracetamol · Bila demam', '2026-11-02'], [
            $kontrol->tekanan_darah, (string) $kontrol->suhu, $kontrol->nadi, $kontrol->saturasi, $kontrol->pernapasan, $kontrol->skala_nyeri, $kontrol->terapi, $kontrol->tanggal_kontrol_selanjutnya->toDateString(),
        ]);
    }

    public function test_popup_catat_kontrol_menyembunyikan_tanda_vital_lanjutan_di_balik_toggle(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create(['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => 'Paracetamol', 'status' => 'Ringan']);
        $this->actingAs(User::factory()->create(['role' => 'perawat']));

        $this->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSeeInOrder(['id="catat-kontrol"', 'id="sistolik"', 'id="suhu"', 'id="nadi"', '<details class="pl-lanjutan" onchange="this.open = true" >',
                'id="saturasi"', 'id="pernapasan"', 'name="skala_nyeri"', '</details>', 'id="hasil_pemeriksaan"'], false);
    }

    public function test_tingkat_keparahan_bisa_diubah_dan_tercatat_di_log(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create(['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => 'Paracetamol', 'status' => 'Berat']);
        $this->actingAs(User::factory()->create(['role' => 'perawat']));

        $this->patch(route('laporan-kesehatan.keparahan', $keluhan), ['status' => 'Sedang'])
            ->assertRedirect(route('laporan-kesehatan.show', $keluhan))->assertSessionHas('popup.nada', 'sedang');
        $this->assertSame('Sedang', $keluhan->fresh()->status);
        $this->assertStringContainsString('diubah dari Berat menjadi Sedang', LogAktivitas::sole()->pesan);
        $this->get(route('laporan-kesehatan.index'))->assertSee('data-status="sedang"', false)->assertDontSee('data-status="berat"', false);

        // tingkat yang sama tidak menambah log
        $this->patch(route('laporan-kesehatan.keparahan', $keluhan), ['status' => 'Sedang'])->assertSessionMissing('popup');
        $this->assertSame(1, LogAktivitas::count());
    }

    public function test_ubah_tingkat_keparahan_menampilkan_popup_dengan_efek_sesuai_tingkatnya(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create(['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => 'Paracetamol', 'status' => 'Ringan']);
        $this->actingAs(User::factory()->create(['role' => 'perawat']));

        foreach ([['Ringan', 'Sedang', 'radar'], ['Sedang', 'Berat', 'sirene'], ['Berat', 'Ringan', 'gelembung']] as [$lama, $baru, $efek]) {
            $this->followingRedirects()->patch(route('laporan-kesehatan.keparahan', $keluhan), ['status' => $baru])->assertOk()
                ->assertSee('pl-sukses--'.strtolower($baru), false)->assertSee("pl-efek-$efek", false)
                ->assertSee("diubah dari $lama menjadi $baru.");
        }
    }

    public function test_tingkat_keparahan_menolak_nilai_lain_dan_keluhan_yang_sudah_sembuh(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create(['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => 'Paracetamol', 'status' => 'Berat']);
        $this->actingAs(User::factory()->create(['role' => 'perawat']));

        $this->patch(route('laporan-kesehatan.keparahan', $keluhan), ['status' => 'Kritis'])->assertSessionHasErrors('status');
        $keluhan->update(['status_pemulihan' => 'Sembuh']);
        $this->patch(route('laporan-kesehatan.keparahan', $keluhan), ['status' => 'Sedang'])->assertForbidden();
        $this->assertSame('Berat', $keluhan->fresh()->status);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertDontSee('id="ubah-keparahan"', false);
    }

    public function test_tanda_vital_catat_kontrol_opsional_tapi_tekanan_darah_harus_sepasang(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Paracetamol', 'status' => 'Ringan',
            'keluhan' => 'Demam', 'tanggal_kontrol_selanjutnya' => today(),
        ]);
        $isian = ['hasil_pemeriksaan' => 'Membaik', 'pemeriksa_id' => Pegawai::first()->id, 'obat' => [['nama' => 'Paracetamol']], 'perlu_rujukan' => '0', 'tanggal_kontrol_selanjutnya' => today()->toDateString()];
        $this->actingAs(User::factory()->create());

        $this->get(route('laporan-kesehatan.show', $keluhan))->assertSeeInOrder(['id="catat-kontrol"', 'Kondisi Kesehatan', 'name="sistolik"', 'name="skala_nyeri"', 'Hasil Kontrol'], false);
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['sistolik' => 120])->assertSessionHasErrors('diastolik');
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['diastolik' => 130] + self::VITAL)->assertSessionHasErrors('diastolik');
        $this->assertSame(0, $keluhan->riwayatKontrol()->count());

        // tekanan darah, suhu, dan nadi boleh dikosongkan
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('riwayat_kontrol', ['keluhan_id' => $keluhan->id, 'tekanan_darah' => null, 'suhu' => null, 'nadi' => null]);
    }

    public function test_catat_kontrol_wajib_memilih_pemeriksa_dari_daftar_pegawai(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Paracetamol', 'status' => 'Ringan',
            'keluhan' => 'Demam', 'tanggal_kontrol_selanjutnya' => today(),
        ]);
        $isian = ['hasil_pemeriksaan' => 'Membaik', 'obat' => [['nama' => 'Paracetamol']], 'perlu_rujukan' => '0', 'tanggal_kontrol_selanjutnya' => today()->toDateString()] + self::VITAL;

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSeeInOrder(['Hasil Kontrol', 'Nama pemeriksa', 'data-grup="Dokter">Dokter</li>', Pegawai::where('jabatan', 'Dokter')->value('nama'), 'data-grup="Perawat">Perawat</li>'], false);
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian)->assertSessionHasErrors('pemeriksa_id');
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['pemeriksa_id' => 999])->assertSessionHasErrors('pemeriksa_id');
        $this->assertSame(0, $keluhan->riwayatKontrol()->count());
    }

    public function test_waktu_minum_obat_tersimpan_dan_lainnya_wajib_diberi_keterangan(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Paracetamol', 'status' => 'Ringan',
            'keluhan' => 'Demam', 'tanggal_kontrol_selanjutnya' => today(),
        ]);
        $isian = ['hasil_pemeriksaan' => 'Membaik', 'pemeriksa_id' => Pegawai::first()->id, 'perlu_rujukan' => '0', 'tanggal_kontrol_selanjutnya' => today()->toDateString()] + self::VITAL;
        $this->actingAs(User::factory()->create());

        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['obat' => [['nama' => 'Ibuprofen', 'waktu' => 'Lainnya']]])
            ->assertSessionHasErrors('obat.0.waktu_lain');
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['obat' => [
            ['nama' => 'Paracetamol', 'aturan' => '3×1', 'waktu' => 'Sesudah makan'],
            ['nama' => 'Ibuprofen', 'waktu' => 'Lainnya', 'waktu_lain' => 'Saat nyeri'],
            ['nama' => 'Istirahat'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame("Paracetamol · 3×1 · Sesudah makan\nIbuprofen · - · Saat nyeri\nIstirahat", $keluhan->fresh()->terapi);
        $this->get(route('laporan-kesehatan.show', $keluhan))
            ->assertSeeInOrder(['<th scope="col">Waktu Minum</th>', '<td>Paracetamol</td>', '<td>3×1</td>', '<td>Sesudah makan</td>', '<td>Ibuprofen</td>', '<td>-</td>', '<td>Saat nyeri</td>'], false)
            // isian popup terisi ulang: keterangan selain pilihan baku tampil sebagai "Lainnya"
            ->assertSee('name="obat[1][waktu]" value="Lainnya" data-waktu-obat checked', false)
            ->assertSee('value="Saat nyeri"', false);
    }

    public function test_keluhan_baru_bisa_langsung_dirujuk_ke_luar_poliklinik(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['perlu_rujukan' => '1', 'tempat_rujukan' => 'RSUD Kota Bogor']))->assertSessionHasNoErrors();
        $keluhan = Keluhan::sole();
        $kontrolAwal = $keluhan->riwayatKontrol()->sole();
        $this->assertSame([true, 'RSUD Kota Bogor'], [$kontrolAwal->perlu_rujukan, $kontrolAwal->tempat_rujukan]);
        $this->assertStringContainsString('perlu rujukan ke RSUD Kota Bogor', LogAktivitas::sole()->pesan);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertSeeInOrder(['Riwayat Kontrol', 'Dirujuk', 'RSUD Kota Bogor']);

        // tidak dirujuk: tempat yang terlanjur terisi dibuang
        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['perlu_rujukan' => '0', 'tempat_rujukan' => 'RSUD']))->assertSessionHasNoErrors();
        $terakhir = RiwayatKontrol::latest('id')->first();
        $this->assertSame([false, null], [$terakhir->perlu_rujukan, $terakhir->tempat_rujukan]);
    }

    public function test_tambah_kontrol_dan_sembuh_menampilkan_popup_berbeda(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->followingRedirects()->post(route('laporan-kesehatan.store'), $this->isianKeluhan())->assertOk()->assertSee('pl-sukses--keluhan', false)->assertSee('pl-efek-plus', false);
        $keluhan = Keluhan::sole();
        $this->followingRedirects()->post(route('laporan-kesehatan.kontrol.update', $keluhan), [
            'hasil_pemeriksaan' => 'Membaik', 'pemeriksa_id' => $keluhan->pemeriksa_id, 'obat' => [['nama' => 'Paracetamol']], 'perlu_rujukan' => '0',
        ])->assertOk()->assertSee('pl-sukses--kontrol', false)->assertSee('pl-efek-ekg', false);
        $this->followingRedirects()->from(route('laporan-kesehatan.show', $keluhan))->patch(route('laporan-kesehatan.toggle-sembuh', $keluhan))
            ->assertOk()->assertSee('pl-sukses--sembuh', false)->assertSee('pl-efek-konfeti', false);
    }

    public function test_dokter_memegang_kemampuan_perawat_mencatat_kontrol_menyatakan_sembuh_dan_ekspor_riwayat(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $taruna = Taruna::first();
        $keluhan = Keluhan::create(['taruna_id' => $taruna->id, 'tanggal_awal' => today(), 'keluhan' => 'Demam', 'terapi' => 'Paracetamol', 'status' => 'Ringan']);
        $this->actingAs(User::factory()->create(['role' => 'dokter']));

        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), [
            'hasil_pemeriksaan' => 'Membaik', 'pemeriksa_id' => Pegawai::first()->id, 'obat' => [['nama' => 'Paracetamol']], 'perlu_rujukan' => '0',
        ])->assertSessionHasNoErrors();
        $this->patch(route('laporan-kesehatan.toggle-sembuh', $keluhan))->assertRedirect();
        $this->assertSame('Sembuh', $keluhan->fresh()->status_pemulihan);
        $this->get(route('riwayat-kesehatan.ekspor.satu', $taruna))->assertDownload("riwayat-kesehatan-{$taruna->npm}.pdf");
    }

    public function test_tempat_rujukan_opsional_saat_kontrol_dan_bisa_diisi_kemudian(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $dasar = ['taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Paracetamol', 'status' => 'Berat', 'tanggal_kontrol_selanjutnya' => today()];
        $keluhan = Keluhan::create($dasar + ['keluhan' => 'Patah tulang']);
        $lain = Keluhan::create($dasar + ['keluhan' => 'Demam']);
        $isian = ['hasil_pemeriksaan' => 'Perlu rontgen', 'pemeriksa_id' => Pegawai::first()->id, 'obat' => [['nama' => 'Paracetamol']], 'tanggal_kontrol_selanjutnya' => today()->toDateString()] + self::VITAL;
        $this->actingAs(User::factory()->create(['role' => 'perawat']));

        // dirujuk tanpa tempat (belum jelas), lalu tidak dirujuk: tempat yang terkirim dibuang
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['perlu_rujukan' => '1'])->assertSessionHasNoErrors();
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $isian + ['perlu_rujukan' => '0', 'tempat_rujukan' => 'RSUD'])->assertSessionHasNoErrors();
        [$dirujuk, $tidak] = $keluhan->riwayatKontrol()->orderBy('id')->get();
        $this->assertSame([true, null, false, null], [$dirujuk->perlu_rujukan, $dirujuk->tempat_rujukan, $tidak->perlu_rujukan, $tidak->tempat_rujukan]);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertSeeInOrder(['Rujukan', 'Dirujuk', 'Tempat belum diisi']);

        $this->patch(route('laporan-kesehatan.kontrol.rujukan', [$keluhan, $dirujuk]), ['tempat_rujukan' => 'RSUD Kota Bogor'])
            ->assertRedirect(route('laporan-kesehatan.show', $keluhan));
        $this->assertSame('RSUD Kota Bogor', $dirujuk->fresh()->tempat_rujukan);
        $this->assertStringContainsString('diisi RSUD Kota Bogor', LogAktivitas::latest('id')->value('pesan'));
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertSeeInOrder(['Dirujuk', 'RSUD Kota Bogor'])->assertDontSee('Tempat belum diisi');

        // kontrol yang tidak dirujuk atau milik keluhan lain tidak bisa diberi tempat rujukan
        $this->patch(route('laporan-kesehatan.kontrol.rujukan', [$keluhan, $tidak]), ['tempat_rujukan' => 'RSUD'])->assertNotFound();
        $this->patch(route('laporan-kesehatan.kontrol.rujukan', [$lain, $dirujuk]), ['tempat_rujukan' => 'RSUD'])->assertNotFound();
        $this->patch(route('laporan-kesehatan.kontrol.rujukan', [$keluhan, $dirujuk]), ['tempat_rujukan' => ''])->assertSessionHasErrors('tempat_rujukan');
    }

    public function test_status_pemulihan_tampil_sebagai_penanda_pekat_tanpa_titik(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'terapi' => 'Obat', 'status' => 'Ringan',
            'keluhan' => 'Pusing', 'tanggal_kontrol_selanjutnya' => today()->addDay(),
        ]);

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSee('<span class="ik-tanda ik-tanda--lg ik-tanda--rawat">', false)
            ->assertDontSee('pl-badge pl-badge-lg', false);
    }

    public function test_waktu_laporan_tidak_boleh_di_masa_depan(): void
    {
        $this->seed(TarunaSeeder::class);

        $this->actingAs(User::factory()->create())->post(route('laporan-kesehatan.store'), [
            'taruna_id' => Taruna::first()->id, 'waktu_laporan' => now()->addHour()->format('Y-m-d\TH:i'),
            'sistolik' => 120, 'diastolik' => 80, 'suhu' => 37, 'nadi' => 80, 'keluhan' => 'Pusing', 'status' => 'Ringan',
            'obat' => [['nama' => 'Istirahat']], 'tanggal_kontrol_selanjutnya' => today()->toDateString(),
        ])->assertSessionHasErrors(['waktu_laporan' => 'Waktu laporan tidak boleh melewati waktu sekarang.']);

        $this->assertSame(0, Keluhan::count());
    }

    /** @return array<string, mixed> */
    private function isianKeluhan(array $ubah = []): array
    {
        return array_merge([
            'taruna_id' => Taruna::first()->id, 'waktu_laporan' => now()->subHour()->format('Y-m-d\TH:i'),
            'sistolik' => 120, 'diastolik' => 80, 'suhu' => 37, 'nadi' => 80, 'keluhan' => 'Pusing', 'status' => 'Sedang',
            'obat' => [['nama' => 'Istirahat']], 'tanggal_kontrol_selanjutnya' => today()->toDateString(),
            'pemeriksa_id' => Pegawai::firstOrCreate(['nama' => 'Rina Kartika, A.Md.Kep.'], ['jabatan' => 'Perawat'])->id,
        ], $ubah);
    }

    /** @return array<string, array{string, bool}> [role, boleh tambah keluhan] */
    public static function roleTambahKeluhan(): array
    {
        return [
            'admin' => ['admin', true],
            'perawat' => ['perawat', true],
            'dokter' => ['dokter', true],
            'psikolog' => ['psikolog', false],
            'asisten kesehatan' => ['asisten_kesehatan', false],
            'pengasuh' => ['pengasuh', false],
        ];
    }

    #[DataProvider('roleTambahKeluhan')]
    public function test_tambah_keluhan_sesuai_role(string $role, bool $boleh): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('laporan-kesehatan.create'))->assertStatus($boleh ? 200 : 403);
        $simpan = $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan());
        $boleh ? $simpan->assertRedirect(route('laporan-kesehatan.index')) : $simpan->assertForbidden();
        $this->assertSame($boleh ? 1 : 0, Keluhan::count());
    }

    public function test_pemeriksa_keluhan_wajib_dipilih_dari_dokter_atau_perawat(): void
    {
        $this->seed([TarunaSeeder::class, PegawaiSeeder::class]);
        $this->actingAs(User::factory()->create());

        $this->get(route('laporan-kesehatan.create'))->assertOk()
            ->assertSeeInOrder(['Pegawai pemeriksa', 'data-grup="Dokter">Dokter</li>', 'data-grup="Perawat">Perawat</li>'], false)
            ->assertDontSee(Pegawai::where('jabatan', 'Psikolog')->value('nama'));
        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['pemeriksa_id' => null]))
            ->assertSessionHasErrors(['pemeriksa_id' => 'Pilih pegawai pemeriksa dari daftar.']);
        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['pemeriksa_id' => Pegawai::where('jabatan', 'Psikolog')->value('id')]))
            ->assertSessionHasErrors('pemeriksa_id');
        $this->assertSame(0, Keluhan::count());
    }

    public function test_taruna_wajib_dipilih_dari_daftar_dan_galatnya_tampil_di_bawah_kolom_cari(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create())->from(route('laporan-kesehatan.create'));

        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['taruna_id' => '']))
            ->assertSessionHasErrors(['taruna_id' => 'Pilih taruna dari daftar hasil pencarian.']);
        $this->followingRedirects()->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['taruna_id' => 999999]))
            ->assertSeeInOrder(['aria-describedby="cari-taruna-galat"', '<ul class="pl-field-error" id="cari-taruna-galat"><li>Pilih taruna dari daftar hasil pencarian.</li></ul>'], false);
        $this->assertSame(0, Keluhan::count());
    }

    public function test_tanda_vital_angka_dan_dalam_batas_wajar(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create());

        foreach ([['sistolik' => '120-80'], ['diastolik' => 120], ['nadi' => 300], ['pernapasan' => 200], ['saturasi' => 20]] as $salah) {
            $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan($salah))->assertSessionHasErrors(array_keys($salah));
        }

        $this->assertSame(0, Keluhan::count());
        $this->get(route('laporan-kesehatan.create'))->assertDontSee('placeholder="120/80"', false)->assertSee('Normal: 36,1–37,2');
    }

    public function test_tanggal_kontrol_opsional_dengan_keterangan_kontrol(): void
    {
        $this->seed(TarunaSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['status' => 'Berat', 'tanggal_kontrol_selanjutnya' => null, 'keterangan_kontrol' => str_repeat('a', 151)]))
            ->assertSessionHasErrors('keterangan_kontrol');
        $this->post(route('laporan-kesehatan.store'), $this->isianKeluhan(['status' => 'Berat', 'tanggal_kontrol_selanjutnya' => null, 'keterangan_kontrol' => 'Belum ditentukan']))
            ->assertSessionHasNoErrors();

        $keluhan = Keluhan::sole();
        $this->assertSame([null, 'Belum ditentukan', 'Belum ditentukan'], [$keluhan->tanggal_kontrol_selanjutnya, $keluhan->keterangan_kontrol, $keluhan->riwayatKontrol()->sole()->keterangan_kontrol]);
        $this->assertStringContainsString('kontrol selanjutnya Belum ditentukan', LogAktivitas::sole()->pesan);
        $this->get(route('laporan-kesehatan.index'))->assertSee('data-kontrol="tanpa"', false)->assertSee('<span>Belum ditentukan</span>', false);

        // isian tanggal di kedua formulir tidak boleh required di browser
        foreach ([route('laporan-kesehatan.create'), route('laporan-kesehatan.show', $keluhan)] as $url) {
            $this->assertMatchesRegularExpression('/<input[^>]*name="tanggal_kontrol_selanjutnya"(?![^>]*required)[^>]*>/', $this->get($url)->getContent());
        }

        // catat kontrol: keterangan baru menggantikan yang lama, tanggal tetap boleh kosong
        $kontrol = ['hasil_pemeriksaan' => 'Membaik', 'pemeriksa_id' => $keluhan->pemeriksa_id, 'obat' => [['nama' => 'Paracetamol']], 'perlu_rujukan' => '0'];
        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $kontrol + ['keterangan_kontrol' => '3 bulan dari sekarang'])->assertSessionHasNoErrors();
        $this->assertSame('3 bulan dari sekarang', $keluhan->fresh()->keterangan_kontrol);
        $this->get(route('laporan-kesehatan.show', $keluhan))->assertSee('<span>3 bulan dari sekarang</span>', false);

        $this->post(route('laporan-kesehatan.kontrol.update', $keluhan), $kontrol)->assertSessionHasNoErrors();
        $this->assertNull($keluhan->fresh()->keterangan_kontrol);
        $this->assertStringContainsString('tanpa jadwal kontrol', LogAktivitas::latest('id')->first()->pesan);
        $this->get(route('laporan-kesehatan.ekspor'))->assertOk();
    }

    public function test_tabel_laporan_memisahkan_tiap_terapi_dalam_satu_keluhan(): void
    {
        $this->seed(TarunaSeeder::class);
        Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today(), 'status' => 'Ringan', 'keluhan' => 'Demam',
            'terapi' => "Paracetamol · 3x1 · Sesudah makan\nVitamin C",
        ]);

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.index'))->assertOk()
            ->assertSeeInOrder(['<li>Paracetamol<small>3x1 · Sesudah makan</small></li>', '<li>Vitamin C</li>'], false);
    }

    public function test_detail_menandai_kontrol_terlambat_dan_terapi_lama_tetap_terbaca(): void
    {
        $this->seed(TarunaSeeder::class);
        $keluhan = Keluhan::create([
            'taruna_id' => Taruna::first()->id, 'tanggal_awal' => today()->subDays(5), 'terapi' => 'Kompres hangat, istirahat', 'status' => 'Sedang',
            'keluhan' => 'Keseleo', 'tanggal_kontrol_selanjutnya' => today()->subDays(2),
        ]);

        $this->actingAs(User::factory()->create())->get(route('laporan-kesehatan.show', $keluhan))->assertOk()
            ->assertSee('Terlambat 2 hari')
            ->assertSee('<td>Kompres hangat, istirahat</td>', false)
            ->assertDontSee('Keterangan Lainnya')
            ->assertDontSee('name="keterangan"', false)
            ->assertDontSee('>No<', false);
    }
}
