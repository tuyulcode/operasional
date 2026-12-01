<?php

namespace Tests\Feature;

use App\Exports\RekapStrukBbmExport;
use App\Http\Controllers\RekapanController;
use App\Models\Area;
use App\Models\HargaBbm;
use App\Models\JenisKendaraan;
use App\Models\Kendaraan;
use App\Models\PemakaianBbm;
use App\Models\PengaturanLaporan;
use App\Models\Ppn;
use App\Models\TagihanAir;
use App\Models\TagihanAirFoto;
use App\Models\TitikMeter;
use App\Models\User;
use App\Services\RekapanExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Drawing as SpreadsheetDrawing;
use Tests\TestCase;

class PengaturanLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Storage::disk('public')->delete('test-foto-meter.png');
        Storage::disk('public')->delete('test-foto-struk.png');

        parent::tearDown();
    }

    private function seedReport(): User
    {
        $user = User::create(['username' => 'admin', 'password_hash' => bcrypt('secret'), 'role' => 'admin']);
        Ppn::create(['persentase' => 11, 'status' => 'aktif']);

        $area = Area::create(['nama' => 'Hotel', 'alamat' => null, 'kena_ppn' => false]);
        $titikMeter = TitikMeter::create([
            'area_id' => $area->id,
            'nama' => 'Barak 1',
            'meter_faktor' => 1,
            'tarif_harga' => 5000,
            'status' => 'aktif',
        ]);

        $tagihan = TagihanAir::create([
            'titik_meter_id' => $titikMeter->id,
            'periode' => '2026-08-01',
            'meter_lalu' => 0,
            'meter_ini' => 100,
            'meter_faktor' => 1,
            'tarif' => 5000,
            'pemakaian' => 100,
            'jumlah' => 500000,
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('test-foto-meter.png', $png);

        TagihanAirFoto::create([
            'tagihan_air_id' => $tagihan->id,
            'path_foto' => 'test-foto-meter.png',
        ]);

        return $user;
    }

    private function seedPhotoRows(int $count, int $imageWidth = 400, int $imageHeight = 300): User
    {
        $user = $this->seedReport();
        $area = Area::where('nama', 'Hotel')->firstOrFail();

        for ($i = 2; $i <= $count; $i++) {
            $titikMeter = TitikMeter::create([
                'area_id' => $area->id,
                'nama' => 'Barak '.$i,
                'meter_faktor' => 1,
                'tarif_harga' => 5000,
                'status' => 'aktif',
            ]);

            $tagihan = TagihanAir::create([
                'titik_meter_id' => $titikMeter->id,
                'periode' => '2026-08-01',
                'meter_lalu' => 0,
                'meter_ini' => 100,
                'meter_faktor' => 1,
                'tarif' => 5000,
                'pemakaian' => 100,
                'jumlah' => 500000,
            ]);

            TagihanAirFoto::create([
                'tagihan_air_id' => $tagihan->id,
                'path_foto' => 'test-foto-meter.png',
            ]);
        }

        $image = imagecreatetruecolor($imageWidth, $imageHeight);
        imagefill($image, 0, 0, imagecolorallocate($image, 210, 225, 240));
        imagepng($image, Storage::disk('public')->path('test-foto-meter.png'));
        imagedestroy($image);

        return $user;
    }

    private function excelPhotoDrawings(User $user, float $lebar, float $tinggi)
    {
        $this->actingAs($user)->put('/pengaturan-laporan', [
            'foto_meter_lebar_mm' => $lebar,
            'foto_meter_tinggi_mm' => $tinggi,
        ])->assertSessionHas('success');

        $report = (new RekapanController)
            ->buildReport(Request::create('/rekapan', 'GET', ['bulan' => '2026-08']));

        return collect(RekapanExcel::generate($report)->getSheet(0)->getDrawingCollection())
            ->filter(fn ($drawing) => str_starts_with($drawing->getName(), 'foto-'))
            ->values();
    }

    private function strukExcelSheet(int $count, float $lebar, float $tinggi): array
    {
        $path = Storage::disk('public')->path('test-foto-struk.png');

        if (! is_file($path)) {
            $image = imagecreatetruecolor(400, 300);
            imagefill($image, 0, 0, imagecolorallocate($image, 210, 225, 240));
            imagepng($image, $path);
            imagedestroy($image);
        }

        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'no' => $i,
                'plat_nomor' => 'B 1234 XYZ',
                'tanggal' => '2026-11-0'.$i,
                'bukti_path' => $path,
                'is_image' => true,
            ];
        }

        $data = [
            'platNomor' => 'B 1234 XYZ',
            'periodeLabel' => '01 Nov 2026 - 30 Nov 2026',
            'tanggalAwal' => '2026-11-01',
            'tanggalAkhir' => '2026-11-30',
            'rows' => $rows,
            'fotoLebarMm' => $lebar,
            'fotoTinggiMm' => $tinggi,
        ];

        $sheet = RekapStrukBbmExport::generate($data)->getSheet(0);

        $drawings = collect($sheet->getDrawingCollection())
            ->filter(fn ($drawing) => str_starts_with($drawing->getName(), 'foto-'))
            ->values();

        return ['sheet' => $sheet, 'drawings' => $drawings];
    }

    private function strukExcelPhotoDrawings(int $count, float $lebar, float $tinggi)
    {
        return $this->strukExcelSheet($count, $lebar, $tinggi)['drawings'];
    }

    public function test_settings_page_can_be_opened_and_updated(): void
    {
        $user = $this->seedReport();

        $this->actingAs($user)->get('/pengaturan-laporan')
            ->assertOk()
            ->assertSee('Ukuran Foto Meter pada Laporan')
            ->assertSee('38');

        $this->actingAs($user)->put('/pengaturan-laporan', [
            'foto_meter_lebar_mm' => 50,
            'foto_meter_tinggi_mm' => 40,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan_laporan', [
            'foto_meter_lebar_mm' => 50,
            'foto_meter_tinggi_mm' => 40,
        ]);
    }

    public function test_bbm_settings_tab_can_be_opened_and_updated(): void
    {
        $user = $this->seedReport();

        $this->actingAs($user)->get('/pengaturan-laporan?tab=bbm')
            ->assertOk()
            ->assertSee('Ukuran Foto Struk BBM pada Laporan')
            ->assertSee('foto_struk_bbm_lebar_mm', false);

        $this->actingAs($user)->put('/pengaturan-laporan', [
            'tab' => 'bbm',
            'foto_struk_bbm_lebar_mm' => 55,
            'foto_struk_bbm_tinggi_mm' => 70,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan_laporan', [
            'foto_struk_bbm_lebar_mm' => 55,
            'foto_struk_bbm_tinggi_mm' => 70,
            'foto_meter_lebar_mm' => 38,
            'foto_meter_tinggi_mm' => 27,
        ]);
    }

    public function test_bbm_setting_is_used_by_rekap_struk(): void
    {
        $user = $this->seedReport();

        $jenis = JenisKendaraan::create(['nama_merek' => 'Toyota']);
        $kendaraan = Kendaraan::create([
            'jenis_kendaraan_id' => $jenis->id,
            'plat_nomor' => 'B 1234 XYZ',
            'nama_jenis' => 'Roda 4',
            'unit' => null,
        ]);

        $this->actingAs($user)->put('/pengaturan-laporan', [
            'tab' => 'bbm',
            'foto_struk_bbm_lebar_mm' => 60,
            'foto_struk_bbm_tinggi_mm' => 80,
        ])->assertSessionHas('success');

        $response = $this->actingAs($user)->get('/pemakaian-bbm/rekap-struk?'.http_build_query([
            'kendaraan_id' => $kendaraan->id,
            'tanggal_awal' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
        ]));

        $response->assertOk();

        $report = $response->viewData('report');

        $this->assertSame('B 1234 XYZ', $report['platNomor']);
        $this->assertSame(60.0, $report['fotoLebarMm']);
        $this->assertSame(80.0, $report['fotoTinggiMm']);
    }

    public function test_rekap_struk_can_filter_by_lokasi(): void
    {
        $user = $this->seedReport();

        $jenis = JenisKendaraan::create(['nama_merek' => 'Toyota']);
        $kendaraan = Kendaraan::create([
            'jenis_kendaraan_id' => $jenis->id,
            'plat_nomor' => 'B 1234 XYZ',
            'nama_jenis' => 'Roda 4',
            'unit' => null,
        ]);

        $harga = HargaBbm::create([
            'tanggal_berlaku' => '2026-11-01',
            'harga_pertamax' => 10000,
            'harga_pertadex' => 12000,
        ]);

        foreach (['paiton' => '2026-11-02', 'luar_paiton' => '2026-11-03'] as $lokasi => $tanggal) {
            PemakaianBbm::create([
                'kendaraan_id' => $kendaraan->id,
                'harga_bbm_id' => $harga->id,
                'tanggal' => $tanggal,
                'lokasi_pembelian' => $lokasi,
                'dicatat_oleh' => $user->id,
            ]);
        }

        $base = [
            'kendaraan_id' => $kendaraan->id,
            'tanggal_awal' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
        ];

        $paiton = $this->actingAs($user)->get('/pemakaian-bbm/rekap-struk?'.http_build_query($base + ['lokasi_pembelian' => 'paiton']));
        $paiton->assertOk();
        $paitonReport = $paiton->viewData('report');
        $this->assertSame('Paiton', $paitonReport['lokasiLabel']);
        $this->assertCount(1, $paitonReport['rows']);

        $luarPaiton = $this->actingAs($user)->get('/pemakaian-bbm/rekap-struk?'.http_build_query($base + ['lokasi_pembelian' => 'luar_paiton']));
        $luarPaiton->assertOk();
        $luarReport = $luarPaiton->viewData('report');
        $this->assertSame('Luar Paiton', $luarReport['lokasiLabel']);
        $this->assertCount(1, $luarReport['rows']);

        $semua = $this->actingAs($user)->get('/pemakaian-bbm/rekap-struk?'.http_build_query($base));
        $semua->assertOk();
        $semuaReport = $semua->viewData('report');
        $this->assertSame('Semua Lokasi', $semuaReport['lokasiLabel']);
        $this->assertCount(2, $semuaReport['rows']);
    }

    public function test_setting_is_used_by_rekapan_exports(): void
    {
        $user = $this->seedReport();

        $this->actingAs($user)->put('/pengaturan-laporan', [
            'foto_meter_lebar_mm' => 45.5,
            'foto_meter_tinggi_mm' => 32.5,
        ])->assertSessionHas('success');

        $report = (new RekapanController)
            ->buildReport(Request::create('/rekapan', 'GET', ['bulan' => '2026-08']));

        $this->assertSame(45.5, $report['fotoMeter']['lebar_mm']);
        $this->assertSame(32.5, $report['fotoMeter']['tinggi_mm']);

        $this->actingAs($user)->get('/rekapan/pdf?bulan=2026-08')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($user)->get('/rekapan/excel?bulan=2026-08')
            ->assertOk();
    }

    public function test_setting_uses_default_when_row_is_missing(): void
    {
        PengaturanLaporan::query()->delete();

        $pengaturan = PengaturanLaporan::current();

        $this->assertSame(PengaturanLaporan::DEFAULT_FOTO_LEBAR_MM, $pengaturan->foto_meter_lebar_mm);
        $this->assertSame(PengaturanLaporan::DEFAULT_FOTO_TINGGI_MM, $pengaturan->foto_meter_tinggi_mm);
    }

    public function test_large_photo_setting_is_exported_without_errors(): void
    {
        $user = $this->seedReport();

        $this->actingAs($user)->put('/pengaturan-laporan', [
            'foto_meter_lebar_mm' => 110,
            'foto_meter_tinggi_mm' => 90,
        ])->assertSessionHas('success');

        $this->actingAs($user)->get('/rekapan/pdf?bulan=2026-08')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($user)->get('/rekapan/excel?bulan=2026-08')
            ->assertOk();
    }

    public function test_excel_large_photos_are_not_scaled_down_and_use_one_per_row(): void
    {
        $user = $this->seedPhotoRows(4);

        $drawings = $this->excelPhotoDrawings($user, 110, 90);

        $this->assertCount(4, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(416, $drawing->getWidth());
            $this->assertSame(312, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(4, $photoRows);
    }

    public function test_excel_three_photos_fall_back_to_two_per_row_when_needed(): void
    {
        $user = $this->seedPhotoRows(3);

        $drawings = $this->excelPhotoDrawings($user, 50, 40);

        $this->assertCount(3, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(189, $drawing->getWidth());
            $this->assertSame(142, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(2, $photoRows);
    }

    public function test_excel_default_size_puts_four_photos_in_one_row_without_scaling(): void
    {
        $user = $this->seedPhotoRows(4);

        $drawings = $this->excelPhotoDrawings($user, 38, 27);

        $this->assertCount(4, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(136, $drawing->getWidth());
            $this->assertSame(102, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(1, $photoRows);
    }

    public function test_excel_struk_default_size_puts_four_photos_in_one_row(): void
    {
        $drawings = $this->strukExcelPhotoDrawings(4, 38, 27);

        $this->assertCount(4, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(136, $drawing->getWidth());
            $this->assertSame(102, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(1, $photoRows);
    }

    public function test_excel_struk_three_photos_fall_back_to_two_per_row(): void
    {
        $drawings = $this->strukExcelPhotoDrawings(3, 50, 40);

        $this->assertCount(3, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(189, $drawing->getWidth());
            $this->assertSame(142, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(2, $photoRows);
    }

    public function test_excel_struk_large_photos_use_one_per_row(): void
    {
        $drawings = $this->strukExcelPhotoDrawings(4, 110, 90);

        $this->assertCount(4, $drawings);
        foreach ($drawings as $drawing) {
            $this->assertSame(416, $drawing->getWidth());
            $this->assertSame(312, $drawing->getHeight());
        }

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(4, $photoRows);
    }

    public function test_excel_struk_leftover_photo_stays_in_first_slot(): void
    {
        $drawings = $this->strukExcelPhotoDrawings(5, 38, 27);

        $this->assertCount(5, $drawings);

        $coords = $drawings->map(fn ($drawing) => $drawing->getCoordinates())->all();
        $this->assertStringStartsWith('A', $coords[4]);
        $this->assertNotSame(substr($coords[0], 1), substr($coords[4], 1));

        $photoRows = $drawings
            ->map(fn ($drawing) => preg_replace('/^[A-Z]+/', '', $drawing->getCoordinates()))
            ->unique();
        $this->assertCount(2, $photoRows);
    }

    public function test_excel_struk_photos_are_middle_center(): void
    {
        $result = $this->strukExcelSheet(4, 38, 27);
        $sheet = $result['sheet'];
        $drawings = $result['drawings'];

        $this->assertCount(4, $drawings);

        $first = $drawings[0];
        $photoRow = (int) preg_replace('/[A-Z]+/', '', $first->getCoordinates());

        $this->assertSame(112, SpreadsheetDrawing::pointsToPixels($sheet->getRowDimension($photoRow)->getRowHeight()));
        $this->assertSame(5, $first->getOffsetY());
        $this->assertGreaterThan(0, $first->getOffsetX());
    }
}
