<?php

namespace App\Http\Controllers;

use App\Models\PengaturanLaporan;
use Illuminate\Http\Request;

class PengaturanLaporanController extends Controller
{
    public function index(Request $request)
    {
        $tab = $this->resolveTab($request->query('tab'));
        $pengaturan = PengaturanLaporan::current();

        return view('pengaturan-laporan.index', compact('pengaturan', 'tab'));
    }

    public function update(Request $request)
    {
        $tab = $this->resolveTab($request->input('tab'));

        if ($tab === 'bbm') {
            $validated = $request->validate([
                'foto_struk_bbm_lebar_mm' => 'required|numeric|min:5|max:120',
                'foto_struk_bbm_tinggi_mm' => 'required|numeric|min:5|max:120',
            ], [
                'foto_struk_bbm_lebar_mm.required' => 'Lebar maksimal foto struk BBM wajib diisi.',
                'foto_struk_bbm_lebar_mm.numeric' => 'Lebar maksimal foto struk BBM harus berupa angka.',
                'foto_struk_bbm_lebar_mm.min' => 'Lebar maksimal foto struk BBM minimal 5 mm.',
                'foto_struk_bbm_lebar_mm.max' => 'Lebar maksimal foto struk BBM maksimal 120 mm.',
                'foto_struk_bbm_tinggi_mm.required' => 'Tinggi maksimal foto struk BBM wajib diisi.',
                'foto_struk_bbm_tinggi_mm.numeric' => 'Tinggi maksimal foto struk BBM harus berupa angka.',
                'foto_struk_bbm_tinggi_mm.min' => 'Tinggi maksimal foto struk BBM minimal 5 mm.',
                'foto_struk_bbm_tinggi_mm.max' => 'Tinggi maksimal foto struk BBM maksimal 120 mm.',
            ]);

            $message = 'Pengaturan ukuran foto struk BBM berhasil diperbarui.';
        } else {
            $validated = $request->validate([
                'foto_meter_lebar_mm' => 'required|numeric|min:5|max:120',
                'foto_meter_tinggi_mm' => 'required|numeric|min:5|max:120',
            ], [
                'foto_meter_lebar_mm.required' => 'Lebar maksimal foto meter wajib diisi.',
                'foto_meter_lebar_mm.numeric' => 'Lebar maksimal foto meter harus berupa angka.',
                'foto_meter_lebar_mm.min' => 'Lebar maksimal foto meter minimal 5 mm.',
                'foto_meter_lebar_mm.max' => 'Lebar maksimal foto meter maksimal 120 mm.',
                'foto_meter_tinggi_mm.required' => 'Tinggi maksimal foto meter wajib diisi.',
                'foto_meter_tinggi_mm.numeric' => 'Tinggi maksimal foto meter harus berupa angka.',
                'foto_meter_tinggi_mm.min' => 'Tinggi maksimal foto meter minimal 5 mm.',
                'foto_meter_tinggi_mm.max' => 'Tinggi maksimal foto meter maksimal 120 mm.',
            ]);

            $message = 'Pengaturan ukuran gambar laporan berhasil diperbarui.';
        }

        $pengaturan = PengaturanLaporan::query()->firstOrCreate([], [
            'foto_meter_lebar_mm' => PengaturanLaporan::DEFAULT_FOTO_LEBAR_MM,
            'foto_meter_tinggi_mm' => PengaturanLaporan::DEFAULT_FOTO_TINGGI_MM,
            'foto_struk_bbm_lebar_mm' => PengaturanLaporan::DEFAULT_FOTO_STRUK_LEBAR_MM,
            'foto_struk_bbm_tinggi_mm' => PengaturanLaporan::DEFAULT_FOTO_STRUK_TINGGI_MM,
        ]);

        $pengaturan->update($validated);

        return redirect()->route('pengaturan-laporan.index', ['tab' => $tab])
            ->with('success', $message);
    }

    private function resolveTab(?string $tab): string
    {
        return $tab === 'bbm' ? 'bbm' : 'tagihan-air';
    }
}
