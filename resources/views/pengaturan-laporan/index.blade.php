@extends('layouts.app')

@section('title', 'Pengaturan Laporan')

@section('content')

  @php($tab = $tab ?? 'tagihan-air')

  <div class="page-header">
    <div class="page-title">Pengaturan Laporan</div>
    <ul class="breadcrumb">
      <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>Pengaturan</li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>Laporan</li>
    </ul>
  </div>

  @if($errors->any())
    <div class="alert-custom alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  <div class="tabs">
    <a href="{{ route('pengaturan-laporan.index', ['tab' => 'tagihan-air']) }}"
       class="tab-link {{ $tab === 'tagihan-air' ? 'active' : '' }}">
      <i class="fa-solid fa-droplet"></i> Tagihan Air
    </a>
    <a href="{{ route('pengaturan-laporan.index', ['tab' => 'bbm']) }}"
       class="tab-link {{ $tab === 'bbm' ? 'active' : '' }}">
      <i class="fa-solid fa-gas-pump"></i> BBM
    </a>
  </div>

  {{-- ===================== TAB TAGIHAN AIR ===================== --}}
  <div style="{{ $tab === 'tagihan-air' ? '' : 'display:none;' }}">
    <div class="card">
      <div class="card-header">
        <div class="card-header-title">
          <h3><i class="fa-solid fa-image" style="color: var(--primary-color); margin-right: 8px;"></i> Ukuran Foto Meter pada Laporan</h3>
          <p>Berlaku untuk Export PDF &amp; Excel Rekapan Tagihan Air, untuk semua area.</p>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('pengaturan-laporan.update') }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="tab" value="tagihan-air">

          <div class="form-grid" style="max-width: 640px;">
            <div class="form-group">
              <label for="foto_meter_lebar_mm">
                <i class="fa-solid fa-ruler-horizontal" style="color: #999; margin-right: 5px;"></i> Lebar Maksimal (mm)
              </label>
              <input type="number" id="foto_meter_lebar_mm" name="foto_meter_lebar_mm"
                     class="form-control" step="0.1" min="5" max="120" required
                     value="{{ old('foto_meter_lebar_mm', $pengaturan->foto_meter_lebar_mm) }}">
              <small style="color: #888; display: block; margin-top: 6px;">Rentang 5 - 120 mm. Rasio foto tetap dijaga.</small>
            </div>

            <div class="form-group">
              <label for="foto_meter_tinggi_mm">
                <i class="fa-solid fa-ruler-vertical" style="color: #999; margin-right: 5px;"></i> Tinggi Maksimal (mm)
              </label>
              <input type="number" id="foto_meter_tinggi_mm" name="foto_meter_tinggi_mm"
                     class="form-control" step="0.1" min="5" max="120" required
                     value="{{ old('foto_meter_tinggi_mm', $pengaturan->foto_meter_tinggi_mm) }}">
              <small style="color: #888; display: block; margin-top: 6px;">Rentang 5 - 120 mm. Rasio foto tetap dijaga.</small>
            </div>
          </div>

          <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-color);">
            <div style="font-size: 0.85rem; font-weight: 600; color: #999; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 14px;">
              <i class="fa-solid fa-eye" style="margin-right: 6px;"></i> Preview Ukuran Foto
            </div>

            <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 10px; padding: 24px; display: flex; align-items: center; justify-content: center;">
              <div id="fotoPreviewBox" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; border: 2px solid #94a3b8; border-radius: 6px; background: #e2e8f0; color: #64748b; transition: width 0.15s ease, height 0.15s ease;">
                <i class="fa-solid fa-image" style="font-size: 1.4rem;"></i>
                <span style="font-size: 0.72rem; font-weight: 600;">Contoh foto</span>
              </div>
            </div>

            <div id="fotoPreviewInfo" style="text-align: center; color: #64748b; font-size: 0.85rem; margin-top: 10px;"></div>
          </div>

          <div class="form-actions" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-floppy-disk"></i> Simpan
            </button>
          </div>
        </form>

        <div style="margin-top: 22px; padding: 14px 16px; background: rgba(64, 153, 255, 0.06); border-left: 4px solid var(--primary-color); border-radius: 8px; color: #475569; font-size: 0.9rem;">
          <i class="fa-solid fa-circle-info" style="color: var(--primary-color); margin-right: 6px;"></i>
          Perubahan langsung dipakai saat mengunduh laporan berikutnya. Ukuran pada Excel otomatis dikonversi dari mm ke piksel. Jumlah foto per baris menyesuaikan otomatis agar gambar tidak terpotong saat diperbesar.
        </div>
      </div>
    </div>
  </div>

  {{-- ===================== TAB BBM ===================== --}}
  <div style="{{ $tab === 'bbm' ? '' : 'display:none;' }}">
    <div class="card">
      <div class="card-header">
        <div class="card-header-title">
          <h3><i class="fa-solid fa-receipt" style="color: var(--primary-color); margin-right: 8px;"></i> Ukuran Foto Struk BBM pada Laporan</h3>
          <p>Berlaku untuk Export PDF &amp; Excel Rekap Struk BBM.</p>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('pengaturan-laporan.update') }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="tab" value="bbm">

          <div class="form-grid" style="max-width: 640px;">
            <div class="form-group">
              <label for="foto_struk_bbm_lebar_mm">
                <i class="fa-solid fa-ruler-horizontal" style="color: #999; margin-right: 5px;"></i> Lebar Maksimal (mm)
              </label>
              <input type="number" id="foto_struk_bbm_lebar_mm" name="foto_struk_bbm_lebar_mm"
                     class="form-control" step="0.1" min="5" max="120" required
                     value="{{ old('foto_struk_bbm_lebar_mm', $pengaturan->foto_struk_bbm_lebar_mm) }}">
              <small style="color: #888; display: block; margin-top: 6px;">Rentang 5 - 120 mm. Rasio foto tetap dijaga.</small>
            </div>

            <div class="form-group">
              <label for="foto_struk_bbm_tinggi_mm">
                <i class="fa-solid fa-ruler-vertical" style="color: #999; margin-right: 5px;"></i> Tinggi Maksimal (mm)
              </label>
              <input type="number" id="foto_struk_bbm_tinggi_mm" name="foto_struk_bbm_tinggi_mm"
                     class="form-control" step="0.1" min="5" max="120" required
                     value="{{ old('foto_struk_bbm_tinggi_mm', $pengaturan->foto_struk_bbm_tinggi_mm) }}">
              <small style="color: #888; display: block; margin-top: 6px;">Rentang 5 - 120 mm. Rasio foto tetap dijaga.</small>
            </div>
          </div>

          <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-color);">
            <div style="font-size: 0.85rem; font-weight: 600; color: #999; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 14px;">
              <i class="fa-solid fa-eye" style="margin-right: 6px;"></i> Preview Ukuran Foto
            </div>

            <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 10px; padding: 24px; display: flex; align-items: center; justify-content: center;">
              <div id="fotoStrukPreviewBox" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; border: 2px solid #94a3b8; border-radius: 6px; background: #e2e8f0; color: #64748b; transition: width 0.15s ease, height 0.15s ease;">
                <i class="fa-solid fa-receipt" style="font-size: 1.4rem;"></i>
                <span style="font-size: 0.72rem; font-weight: 600;">Contoh struk</span>
              </div>
            </div>

            <div id="fotoStrukPreviewInfo" style="text-align: center; color: #64748b; font-size: 0.85rem; margin-top: 10px;"></div>
          </div>

          <div class="form-actions" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-floppy-disk"></i> Simpan
            </button>
          </div>
        </form>

        <div style="margin-top: 22px; padding: 14px 16px; background: rgba(64, 153, 255, 0.06); border-left: 4px solid var(--primary-color); border-radius: 8px; color: #475569; font-size: 0.9rem;">
          <i class="fa-solid fa-circle-info" style="color: var(--primary-color); margin-right: 6px;"></i>
          Pengaturan ini khusus untuk laporan Rekap Struk BBM. Perubahan langsung dipakai saat mengunduh laporan berikutnya, dan ukuran pada Excel otomatis dikonversi dari mm ke piksel.
        </div>
      </div>
    </div>
  </div>

@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const MM_TO_PX = 3.7795275591;

    function initPreview(config) {
      const lebarInput = document.getElementById(config.lebarId);
      const tinggiInput = document.getElementById(config.tinggiId);
      const box = document.getElementById(config.boxId);
      const info = document.getElementById(config.infoId);

      if (!lebarInput || !tinggiInput || !box || !info) {
        return;
      }

      function updatePreview() {
        const lebarMm = Math.max(5, Math.min(120, parseFloat(lebarInput.value) || 38));
        const tinggiMm = Math.max(5, Math.min(120, parseFloat(tinggiInput.value) || 27));

        box.style.width = (lebarMm * MM_TO_PX) + 'px';
        box.style.height = (tinggiMm * MM_TO_PX) + 'px';
        info.textContent = 'Lebar ' + lebarMm + ' mm - Tinggi ' + tinggiMm + ' mm (maksimal, rasio foto dijaga)';
      }

      lebarInput.addEventListener('input', updatePreview);
      tinggiInput.addEventListener('input', updatePreview);
      updatePreview();
    }

    initPreview({
      lebarId: 'foto_meter_lebar_mm',
      tinggiId: 'foto_meter_tinggi_mm',
      boxId: 'fotoPreviewBox',
      infoId: 'fotoPreviewInfo',
    });

    initPreview({
      lebarId: 'foto_struk_bbm_lebar_mm',
      tinggiId: 'foto_struk_bbm_tinggi_mm',
      boxId: 'fotoStrukPreviewBox',
      infoId: 'fotoStrukPreviewInfo',
    });
  });
</script>
@endpush
