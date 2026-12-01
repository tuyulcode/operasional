@extends('layouts.app')

@section('title', 'Rekap Struk BBM')

@section('content')

  <div class="page-header">
    <div class="page-title">Pemakaian BBM</div>
    <ul class="breadcrumb">
      <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>Transaksi</li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>Pemakaian BBM</li>
    </ul>
  </div>

  @if(session('success'))
    <div class="alert-custom alert-success">
      <i class="fa-solid fa-circle-check"></i>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if($errors->any())
    <div class="alert-custom alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  <div class="tabs">
    @unless(Auth::user()->role === 'lingkungan')
    <a href="{{ route('pemakaian-bbm.index') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.index') ? 'active' : '' }}">
      <i class="fa-solid fa-table-list"></i> Input Data
    </a>
    @endunless
    <a href="{{ route('pemakaian-bbm.rekapan') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.rekapan') ? 'active' : '' }}">
      <i class="fa-solid fa-file-invoice"></i> Rekapan
    </a>
    @if(Auth::user()->isAdmin())
      <a href="{{ route('pemakaian-bbm.rekap-struk') }}"
         class="tab-link {{ request()->routeIs('pemakaian-bbm.rekap-struk', 'pemakaian-bbm.export-rekap-struk-*') ? 'active' : '' }}">
        <i class="fa-solid fa-receipt"></i> Rekap Struk
      </a>
    @endif
    @unless(Auth::user()->role === 'lingkungan')
    <a href="{{ route('pemakaian-bbm.pertanggungjawaban') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.pertanggungjawaban') ? 'active' : '' }}">
      <i class="fa-solid fa-file-signature"></i> Pertanggungjawaban
    </a>
    <a href="{{ route('pemakaian-bbm.riwayat') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.riwayat') ? 'active' : '' }}">
      <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
    </a>
    @endunless
  </div>

  <div class="card">
    <div class="card-body">
      <form method="GET" action="{{ route('pemakaian-bbm.rekap-struk') }}" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
        <div class="form-group" style="margin:0; min-width:220px;">
          <label for="kendaraan_id">Plat Nomor <span style="color:#e11d48;">*</span></label>
          <select id="kendaraan_id" name="kendaraan_id" class="form-control" required>
            <option value="">-- Pilih Plat Nomor --</option>
            @foreach($kendaraans as $k)
              <option value="{{ $k->id }}" {{ (string) $kendaraanId === (string) $k->id ? 'selected' : '' }}>
                {{ $k->plat_nomor }} ({{ $k->nama_jenis }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="form-group" style="margin:0; min-width:180px;">
          <label for="lokasi_pembelian">Lokasi</label>
          <select id="lokasi_pembelian" name="lokasi_pembelian" class="form-control">
            <option value="">Semua Lokasi</option>
            <option value="paiton" {{ ($lokasiPembelian ?? null) === 'paiton' ? 'selected' : '' }}>Paiton</option>
            <option value="luar_paiton" {{ ($lokasiPembelian ?? null) === 'luar_paiton' ? 'selected' : '' }}>Luar Paiton</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label for="tanggal_awal">Tanggal Awal</label>
          <input type="text" id="tanggal_awal" name="tanggal_awal" class="form-control"
                 placeholder="dd/mm/yyyy" value="{{ $tanggalAwal ?? '' }}" required>
        </div>
        <div class="form-group" style="margin:0;">
          <label for="tanggal_akhir">Tanggal Akhir</label>
          <input type="text" id="tanggal_akhir" name="tanggal_akhir" class="form-control"
                 placeholder="dd/mm/yyyy" value="{{ $tanggalAkhir ?? '' }}" required>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fa-solid fa-magnifying-glass"></i> Tampilkan
        </button>

        @if($report && count($report['rows']))
          <button type="button" class="btn btn-success" onclick="openExportConfirm()">
            <i class="fa-solid fa-file-export"></i> Export Laporan
          </button>
        @endif
      </form>
    </div>
  </div>

  {{-- MODAL EXPORT (konfirmasi -> pilihan format) --}}
  <div class="modal-overlay" id="exportConfirmModal">
    <div class="modal modal-confirm">

      <div id="exportConfirmStep">
        <div class="modal-body modal-confirm-body">
          <div class="modal-confirm-icon">
            <i class="fa-solid fa-file-export"></i>
          </div>
          <h3 class="modal-confirm-title">Export Laporan?</h3>
          <p class="modal-confirm-text">Apakah Anda yakin ingin export Rekap Struk untuk plat, lokasi, &amp; periode ini?</p>
        </div>
        <div class="modal-footer modal-confirm-footer">
          <button type="button" class="btn btn-secondary" onclick="closeExportConfirm()">Tidak</button>
          <button type="button" class="btn btn-primary" onclick="showExportFormatStep()">Ya</button>
        </div>
      </div>

      <div id="exportFormatStep" style="display:none;">
        <div class="modal-body modal-confirm-body">
          <div class="modal-confirm-icon">
            <i class="fa-solid fa-file-export"></i>
          </div>
          <h3 class="modal-confirm-title">Pilih Format Export</h3>
          <p class="modal-confirm-text">Silakan pilih format laporan yang ingin diunduh.</p>
        </div>
        <div class="modal-footer modal-confirm-footer">
          <a class="btn btn-success"
             href="{{ $report ? route('pemakaian-bbm.export-rekap-struk-excel', array_filter(['kendaraan_id' => $report['kendaraan']->id, 'tanggal_awal' => $report['tanggalAwal'], 'tanggal_akhir' => $report['tanggalAkhir'], 'lokasi_pembelian' => $report['lokasiPembelian'] ?? null])) : '#' }}">
            <i class="fa-solid fa-file-excel"></i> Export Excel
          </a>
          <a class="btn btn-danger"
             href="{{ $report ? route('pemakaian-bbm.export-rekap-struk-pdf', array_filter(['kendaraan_id' => $report['kendaraan']->id, 'tanggal_awal' => $report['tanggalAwal'], 'tanggal_akhir' => $report['tanggalAkhir'], 'lokasi_pembelian' => $report['lokasiPembelian'] ?? null])) : '#' }}">
            <i class="fa-solid fa-file-pdf"></i> Export PDF
          </a>
        </div>
        <div class="modal-footer" style="justify-content:center; padding-top:0;">
          <button type="button" class="btn btn-secondary" onclick="closeExportConfirm()">Tutup</button>
        </div>
      </div>

    </div>
  </div>

  @if($report)
    <div class="card">
      <div class="card-body">
        <h4 style="text-align:center; margin-bottom:4px;">REKAP STRUK BBM</h4>
        <p style="text-align:center; margin-bottom:2px;">Plat Nomor : <b>{{ $report['platNomor'] }}</b></p>
        <p style="text-align:center; margin-bottom:16px;">
          Periode {{ $report['periodeLabel'] }} &middot; Lokasi : <b>{{ $report['lokasiLabel'] }}</b>
        </p>

        <div class="table-responsive">
          <table class="app-sales-table" style="width:100%; max-width:900px; margin:0 auto;">
            <colgroup>
              <col style="width:8%">
              <col style="width:42%">
              <col style="width:50%">
            </colgroup>
            <thead>
              <tr>
                <th style="text-align:center;">No.</th>
                <th>Plat Nomor</th>
                <th>Tanggal Pengisian</th>
              </tr>
            </thead>
            <tbody>
              @forelse($report['rows'] as $row)
                <tr>
                  <td style="text-align:center;">{{ $row['no'] }}</td>
                  <td>{{ $row['plat_nomor'] }}</td>
                  <td>{{ $row['tanggal'] }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" style="text-align:center; padding:16px;">Tidak ada data pada periode ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @php
          $barisFoto = collect($report['rows'])
              ->filter(fn ($row) => !empty($row['bukti_url']) && !empty($row['is_image']))
              ->values();

          $lebarAreaFotoMm = 194.0;
          $ruangSlotMm = 5.0;
          $fotoPerBaris = max(1, min(4, (int) floor($lebarAreaFotoMm / ($report['fotoLebarMm'] + $ruangSlotMm))));
        @endphp

        @if($barisFoto->count())
          <div style="max-width:900px; margin:24px auto 0;">
            <div style="font-weight:700; margin-bottom:8px;">Foto Struk :</div>
            @foreach($barisFoto->chunk($fotoPerBaris) as $chunk)
              @php
                $chunkRows = $chunk->values();
                $slotWidth = round(100 / $fotoPerBaris, 4);
              @endphp
              <table style="border-collapse:collapse; width:100%; margin-bottom:10px; table-layout:fixed;">
                <tr>
                  @for($slot = 0; $slot < $fotoPerBaris; $slot++)
                    @php($fotoRow = $chunkRows[$slot] ?? null)
                    @if($fotoRow)
                      <td style="border:1px solid #333; padding:4px 6px; font-size:12px; font-weight:700; text-align:center; background:#d9e2f3; width:{{ $slotWidth }}%;">
                        {{ $fotoRow['no'] }}. {{ $fotoRow['plat_nomor'] }} - {{ $fotoRow['tanggal'] }}
                      </td>
                    @else
                      <td style="border:none; padding:4px 6px; width:{{ $slotWidth }}%;"></td>
                    @endif
                  @endfor
                </tr>
                <tr>
                  @for($slot = 0; $slot < $fotoPerBaris; $slot++)
                    @php($fotoRow = $chunkRows[$slot] ?? null)
                    @if($fotoRow)
                      <td style="border:1px solid #333; padding:8px; text-align:center; vertical-align:middle; width:{{ $slotWidth }}%;">
                        <img src="{{ $fotoRow['bukti_url'] }}" alt="Foto struk"
                             style="max-width:{{ $report['fotoLebarMm'] }}mm; max-height:{{ $report['fotoTinggiMm'] }}mm; width:auto; height:auto; display:block; margin:0 auto; border:1px solid #888;">
                      </td>
                    @else
                      <td style="border:none; padding:8px; width:{{ $slotWidth }}%;"></td>
                    @endif
                  @endfor
                </tr>
              </table>
            @endforeach
          </div>
        @else
          <p style="text-align:center; color:#999; margin-top:20px;">Tidak ada foto struk pada periode ini.</p>
        @endif
      </div>
    </div>
  @endif

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<style>
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    align-items: center;
    justify-content: center;
    z-index: 1000;
  }
  .modal-overlay.show { display: flex; }
  .modal { background: #fff; border-radius: 12px; width: 90%; }
  .modal-confirm { max-width: 420px; }
  .modal-confirm-body { text-align: center; padding: 32px 24px 8px; }
  .modal-confirm-icon {
    width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 50%;
    background: #ecfdf5; color: #059669; display: flex; align-items: center;
    justify-content: center; font-size: 1.5rem;
  }
  .modal-confirm-title { margin: 0 0 8px; font-size: 1.1rem; font-weight: 700; color: #1f2937; }
  .modal-confirm-text { margin: 0; color: #6b7280; font-size: 0.9rem; line-height: 1.5; }
  .modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 20px; }
  .modal-confirm-footer { justify-content: center; padding-top: 20px; padding-bottom: 24px; }

  .flatpickr-alt {
    cursor: pointer !important;
    background-color: #fff !important;
  }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script>
  function openExportConfirm() {
    document.getElementById('exportConfirmStep').style.display = 'block';
    document.getElementById('exportFormatStep').style.display = 'none';
    document.getElementById('exportConfirmModal').classList.add('show');
  }
  function closeExportConfirm() {
    document.getElementById('exportConfirmModal').classList.remove('show');
  }
  function showExportFormatStep() {
    document.getElementById('exportConfirmStep').style.display = 'none';
    document.getElementById('exportFormatStep').style.display = 'block';
  }
  document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.getElementById('exportConfirmModal');
    if (overlay) {
      overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeExportConfirm();
      });
    }

    const flatpickrOptions = {
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'd/m/Y',
      altInputClass: 'form-control flatpickr-alt',
      allowInput: false,
    };

    flatpickr('#tanggal_awal', flatpickrOptions);
    flatpickr('#tanggal_akhir', flatpickrOptions);
  });
</script>
@endpush
