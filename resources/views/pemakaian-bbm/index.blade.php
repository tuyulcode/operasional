@extends('layouts.app')

@section('title', 'BBM & Consumable')

@section('content')

  @php
    $jenisBbmLabels = [
      'pertamax'       => 'Pertamax',
      'pertadex'       => 'Pertadex',
      'dexlite'        => 'Dexlite',
      'pertamax_turbo' => 'Pertamax Turbo',
      'solar'          => 'Solar',
    ];
    $jenisKendaraanList = $kendaraans->pluck('nama_jenis')->filter()->unique()->sort()->values();
    $adaFilter = request('search') || request('jenis_kendaraan') || request('kendaraan_id') || request('jenis_bbm') || request('lokasi_pembelian');
  @endphp

  <div class="page-header">
    <div class="page-title">BBM & Consumable</div>
    <ul class="breadcrumb">
      <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>Transaksi</li>
      <li><i class="fa-solid fa-angle-right"></i></li>
      <li>BBM & Consumable</li>
    </ul>
  </div>

  @if(session('success'))
    <div class="alert-custom alert-success">
      <i class="fa-solid fa-circle-check"></i>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if(session('error'))
    <div class="alert-custom alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ session('error') }}</span>
    </div>
  @endif

  @if($errors->any())
    <div class="alert-custom alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  <div class="tabs">
    <a href="{{ route('pemakaian-bbm.index') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.index') ? 'active' : '' }}">
      <i class="fa-solid fa-table-list"></i> Input Data
    </a>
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
    <a href="{{ route('pemakaian-bbm.pertanggungjawaban') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.pertanggungjawaban') ? 'active' : '' }}">
      <i class="fa-solid fa-file-signature"></i> Pertanggungjawaban
    </a>
    <a href="{{ route('pemakaian-bbm.riwayat') }}"
       class="tab-link {{ request()->routeIs('pemakaian-bbm.riwayat') ? 'active' : '' }}">
      <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-header-title">
        <h3>BBM & Consumable</h3>
        <p>Input transaksi pemakaian BBM dan Consumable harian per kendaraan</p>
      </div>
      <div class="card-actions">
        <form id="refreshHargaForm" method="POST" action="{{ route('pemakaian-bbm.refresh-harga') }}" style="display:inline-block;">
          @csrf
          <button type="submit" class="btn btn-outline-primary btn-sm" id="btnRefreshHarga" title="Hitung ulang Jumlah kalau ada perubahan Harga BBM">
            <i class="fa-solid fa-rotate"></i> Refresh
          </button>
        </form>
        <button type="button" class="btn btn-primary btn-sm" onclick="openAddPemakaian()">
          <i class="fa-solid fa-plus"></i> Tambah Data
        </button>
      </div>
    </div>
    <div class="card-body" style="padding: 0;">

      {{-- TOOLBAR SEARCH & FILTER (server-side, mencakup semua halaman) --}}
      <div class="table-toolbar">
        <form method="GET" action="{{ route('pemakaian-bbm.index') }}" id="bbmFilterForm">
          <div class="toolbar-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="search" id="bbmSearchInput" class="form-control"
                   placeholder="Cari plat nomor atau tanggal..."
                   value="{{ request('search') }}" autocomplete="off">
          </div>

          <select name="jenis_kendaraan" id="bbmFilterJenisKendaraan" class="form-control toolbar-select">
            <option value="">Semua Jenis Kendaraan</option>
            @foreach($jenisKendaraanList as $jk)
              <option value="{{ $jk }}" {{ request('jenis_kendaraan') === $jk ? 'selected' : '' }}>{{ $jk }}</option>
            @endforeach
          </select>

          <select name="kendaraan_id" id="bbmFilterKendaraan" class="form-control toolbar-select">
            <option value="">Semua Kendaraan</option>
            @foreach($kendaraans as $k)
              <option value="{{ $k->id }}" {{ (string) request('kendaraan_id') === (string) $k->id ? 'selected' : '' }}>
                {{ $k->plat_nomor }} ({{ $k->nama_jenis }})
              </option>
            @endforeach
          </select>

          <select name="jenis_bbm" id="bbmFilterJenis" class="form-control toolbar-select">
            <option value="">Semua Jenis BBM</option>
            @foreach($jenisBbmLabels as $value => $label)
              <option value="{{ $value }}" {{ request('jenis_bbm') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>

          <select name="lokasi_pembelian" id="bbmFilterLokasi" class="form-control toolbar-select">
            <option value="">Semua Lokasi</option>
            <option value="paiton" {{ request('lokasi_pembelian') === 'paiton' ? 'selected' : '' }}>Paiton</option>
            <option value="luar_paiton" {{ request('lokasi_pembelian') === 'luar_paiton' ? 'selected' : '' }}>Luar Paiton</option>
          </select>

          @if($adaFilter)
            <a href="{{ route('pemakaian-bbm.index') }}" class="btn btn-secondary btn-sm" title="Reset filter">
              <i class="fa-solid fa-xmark"></i> Reset
            </a>
          @endif
        </form>
      </div>

      <div class="table-responsive">
        <table class="app-sales-table" style="width:100%;">
          <colgroup>
            <col style="width:4%">
            <col style="width:13%">
            <col style="width:12%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:7%">
            <col style="width:9%">
            <col style="width:8%">
            <col style="width:10%">
            <col style="width:8%">
            <col style="width:9%">
          </colgroup>
          <thead>
            <tr>
              <th>No</th>
              <th style="white-space:nowrap;">Tanggal Pengisian</th>
              <th>Kendaraan</th>
              <th>Jenis BBM</th>
              <th>Lokasi</th>
              <th>Liter</th>
              <th style="text-align:center;">Sparepart</th>
              <th style="text-align:center;">Jasa</th>
              <th>Jumlah</th>
              <th style="text-align:center;">Bukti BBM</th>
              <th style="text-align:center;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse($pemakaianBbms as $i => $item)
            @php
              // Tampilkan liter minimal 2 angka di belakang koma. Digit ketiga (milli)
              // cuma dibuang kalau nol, tapi 2 digit pertama di belakang koma tetap
              // selalu tampil (mis. 2 -> 2,00 ; 18,2 -> 18,20 ; 14,01 tetap 14,01).
              $literDisplay = '-';
              if ($item->liter) {
                $literDisplay = number_format($item->liter, 3, ',', '.');
                if (substr($literDisplay, -1) === '0') {
                  $literDisplay = substr($literDisplay, 0, -1);
                }
              }
            @endphp
            <tr>
              <td>{{ $pemakaianBbms->firstItem() + $i }}</td>
              <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
              <td>{{ $item->kendaraan->plat_nomor ?? '-' }}</td>
              <td>{{ $jenisBbmLabels[$item->jenis_bbm] ?? '-' }}</td>
              <td>{{ $item->lokasi_pembelian === 'luar_paiton' ? 'Luar Paiton' : 'Paiton' }}</td>
              <td>{{ $literDisplay }}</td>
              <td style="text-align:center;">{{ $item->service_oli ? number_format($item->service_oli, 0, ',', '.') : '-' }}</td>
              <td style="text-align:center;">{{ $item->jasa ? number_format($item->jasa, 0, ',', '.') : '-' }}</td>
              <td>{{ number_format($item->jumlah, 0, ',', '.') }}</td>
              <td style="text-align:center;">
                @if($item->bukti_bbm)
                  @php
                    $buktiUrl = asset('storage/' . $item->bukti_bbm);
                    $buktiExt = strtolower(pathinfo($item->bukti_bbm, PATHINFO_EXTENSION));
                  @endphp
                  @if(in_array($buktiExt, ['jpg', 'jpeg', 'png'], true))
                    <div style="position: relative; display: inline-block; line-height: 0;">
                      <a href="{{ $buktiUrl }}" target="_blank" rel="noopener noreferrer" title="Lihat bukti BBM">
                        <img src="{{ $buktiUrl }}" alt="Bukti BBM"
                             style="width: 40px; height: 32px; object-fit: cover; border: 1px solid #ddd; border-radius: 3px;">
                      </a>
                      <a href="{{ $buktiUrl }}" download title="Unduh bukti BBM"
                         style="position: absolute; right: 2px; bottom: 2px; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.65); color: #fff; border-radius: 3px; font-size: 9px; text-decoration: none; line-height: 1;">
                        <i class="fa-solid fa-download"></i>
                      </a>
                    </div>
                  @else
                    <a href="{{ $buktiUrl }}" target="_blank" rel="noopener noreferrer" title="Lihat bukti BBM">
                      <i class="fa-solid fa-file-pdf" style="font-size: 1.4rem; color: #dc3545;"></i>
                    </a>
                  @endif
                @else
                  -
                @endif
              </td>
              <td style="text-align:center;">
                <button type="button" class="btn btn-icon btn-edit" title="Edit"
                        data-id="{{ $item->id }}"
                        data-tanggal="{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}"
                        data-kendaraan-id="{{ $item->kendaraan_id }}"
                        data-jenis-bbm="{{ $item->jenis_bbm }}"
                        data-lokasi-pembelian="{{ $item->lokasi_pembelian }}"
                        data-liter="{{ $item->liter }}"
                        data-rp="{{ $item->rp }}"
                        data-service-oli="{{ $item->service_oli }}"
                        data-jasa="{{ $item->jasa }}"
                        data-bukti-bbm-url="{{ $item->bukti_bbm ? asset('storage/' . $item->bukti_bbm) : '' }}"
                        onclick="openEditPemakaian(this)">
                  <i class="fa-solid fa-pen"></i>
                </button>
                @if(Auth::user()->role === 'petugas')
                <button type="button" class="btn btn-icon" disabled title="Anda tidak memiliki akses untuk menghapus data">
                  <i class="fa-solid fa-lock"></i>
                </button>
                @else
                <button type="button" class="btn btn-icon btn-delete" title="Hapus"
                        data-id="{{ $item->id }}"
                        onclick="openDeletePemakaian(this)">
                  <i class="fa-solid fa-trash-can"></i>
                </button>
                @endif
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="11" style="text-align: center; padding: 30px; color: #999;">
                <i class="fa-solid fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 8px; opacity: 0.3;"></i>
                @if($adaFilter)
                  Tidak ada data yang cocok dengan pencarian
                @else
                  Belum ada data pemakaian BBM & Consumable
                @endif
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $pemakaianBbms])
    </div>
  </div>

  {{-- MODAL TAMBAH / EDIT --}}
  <div class="modal-overlay" id="pemakaianModal">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title" id="pemakaianModalTitle">{{ $edit ? 'Edit Pemakaian BBM' : 'Tambah Pemakaian BBM' }}</h3>
        <button type="button" class="modal-close" onclick="closePemakaianModal()">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <form id="pemakaianForm" class="ajax-form" method="POST" enctype="multipart/form-data"
            action="{{ $edit ? route('pemakaian-bbm.update', $edit->id) : route('pemakaian-bbm.store') }}">
        @csrf
        <input type="hidden" name="_method" id="pemakaianMethod" value="{{ $edit ? 'PUT' : '' }}">

        <div class="modal-body">

          <h4 class="form-section-title">Pemakaian BBM</h4>
          <div class="form-grid">
            <div class="form-group">
              <label for="tanggal">Tanggal Pengisian</label>
              <input type="text" id="tanggal" name="tanggal" class="form-control"
                     value="{{ old('tanggal', $edit->tanggal ?? '') }}" required>
              <small class="form-hint form-hint-spacer">&nbsp;</small>
            </div>

            <div class="form-group searchable-select" id="kendaraanSelectWrap">
              <label for="kendaraan_search">Kendaraan</label>
              <div class="kendaraan-input-wrap">
                <input type="text" id="kendaraan_search" class="form-control" placeholder="-- Cari kendaraan --" autocomplete="off" readonly>
                <i class="fa-solid fa-chevron-down kendaraan-arrow"></i>
              </div>
              <input type="hidden" id="kendaraan_id" name="kendaraan_id" value="{{ old('kendaraan_id', $edit->kendaraan_id ?? '') }}" required>
              <div class="searchable-dropdown" id="kendaraanDropdown">
                <div class="searchable-dropdown-search">
                  <input type="text" id="kendaraan_dropdown_search" class="form-control" placeholder="Cari kendaraan..." autocomplete="off">
                </div>
                <div class="searchable-dropdown-list" id="kendaraanDropdownList"></div>
              </div>
              <small class="form-hint form-hint-spacer">&nbsp;</small>
            </div>

            <div class="form-group">
              <label for="jenis_bbm">Jenis BBM</label>
              <select id="jenis_bbm" name="jenis_bbm" class="form-control" required>
                <option value="">-- Pilih Jenis BBM --</option>
                @foreach($jenisBbmLabels as $value => $label)
                  <option value="{{ $value }}" {{ old('jenis_bbm', $edit->jenis_bbm ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
              <small class="form-hint form-hint-spacer">&nbsp;</small>
            </div>

            <div class="form-group">
              <label for="harga_per_liter_display">Harga per Liter</label>
              <input type="text" id="harga_per_liter_display" class="form-control" readonly
                     placeholder="Isi tanggal & jenis BBM dulu" style="background:#f3f4f6; cursor:not-allowed;">
              <small class="form-hint form-hint-spacer" id="hargaHint">&nbsp;</small>
              <small class="form-hint form-error" id="hargaError" style="display:none;">Belum ada harga BBM untuk periode ini. Silakan cek kembali di Master Data Harga BBM.</small>
            </div>

            <div class="form-group">
              <label>Lokasi Pembelian</label>
              <div class="radio-group">
                <label class="radio-option">
                  <input type="radio" name="lokasi_pembelian" value="paiton"
                         {{ old('lokasi_pembelian', $edit->lokasi_pembelian ?? '') == 'paiton' ? 'checked' : '' }} required>
                  <span>Paiton</span>
                </label>
                <label class="radio-option">
                  <input type="radio" name="lokasi_pembelian" value="luar_paiton"
                         {{ old('lokasi_pembelian', $edit->lokasi_pembelian ?? '') == 'luar_paiton' ? 'checked' : '' }}>
                  <span>Luar Paiton</span>
                </label>
              </div>
            </div>

            {{-- Cell kosong: biar Lokasi Pembelian sendirian di barisnya,
                 Liter & Total Harga bersebelahan di baris berikutnya --}}
            <div class="form-group"></div>

            <div class="form-group form-group-tight">
              <label for="liter">Liter</label>
              <input type="text" inputmode="decimal" id="liter" name="liter" class="form-control"
                     placeholder="00,000" value="{{ old('liter', isset($edit->liter) ? str_replace('.', ',', (string) $edit->liter) : '') }}">
              <small class="form-hint" id="literHint">Input 0, jika tidak ada data (maks. 2 angka di depan koma, 3 angka di belakang koma)</small>
              <small class="form-hint form-error" id="literError" style="display:none;">Inputan didepan koma maksimal harus 2 angka, dan 3 angka untuk dibelakang koma</small>
            </div>

            <div class="form-group form-group-tight">
              <label for="total_harga">Total Harga (Rp)</label>
              <input type="text" inputmode="numeric" id="total_harga" name="total_harga" class="form-control"
                     value="{{ old('total_harga', $edit->rp ?? '') }}">
              <small class="form-hint form-error" id="totalHargaError" style="display:none;">Total Harga menghasilkan Liter melebihi batas (maks. 99 liter)</small>
            </div>
          </div>

          <div class="form-group">
            <label for="bukti_bbm">Bukti BBM</label>
            <input type="file" id="bukti_bbm" name="bukti_bbm" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
            <small class="form-hint">Format JPG, PNG, atau PDF; maksimal 5 MB. Kosongkan jika tidak ingin mengganti bukti.</small>
            <div id="buktiBbmTersimpan" style="{{ $edit && $edit->bukti_bbm ? 'margin-top:8px;' : 'display:none; margin-top:8px;' }}">
              <a id="buktiBbmTersimpanLink"
                 href="{{ $edit && $edit->bukti_bbm ? asset('storage/' . $edit->bukti_bbm) : '#' }}"
                 target="_blank" rel="noopener noreferrer">Lihat bukti yang tersimpan</a>
            </div>
          </div>

          <hr class="form-section-divider">

          <h4 class="form-section-title">Consumable Kendaraan</h4>
          <div class="form-grid">
            <div class="form-group">
              <label for="service_oli">Sparepart Consumable (Rp)</label>
              <input type="text" inputmode="numeric" id="service_oli" name="service_oli" class="form-control"
                     value="{{ old('service_oli', $edit->service_oli ?? '') }}">
              <small class="form-hint">Input 0, jika tidak ada data</small>
            </div>

            <div class="form-group">
              <label for="jasa">Jasa (Rp)</label>
              <input type="text" inputmode="numeric" id="jasa" name="jasa" class="form-control"
                     value="{{ old('jasa', $edit->jasa ?? '') }}">
              <small class="form-hint">Input 0, jika tidak ada data</small>
            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closePemakaianModal()">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- MODAL KONFIRMASI HAPUS --}}
  <div class="modal-overlay" id="deletePemakaianModal">
    <div class="modal modal-confirm">
      <div class="modal-body modal-confirm-body">
        <div class="modal-confirm-icon">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="modal-confirm-title">Hapus Data Pemakaian?</h3>
        <p class="modal-confirm-text">Tindakan ini tidak dapat dibatalkan.</p>
      </div>
      <form id="deletePemakaianForm" class="ajax-form" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="modal-footer modal-confirm-footer">
          <button type="button" class="btn btn-secondary" onclick="closeDeletePemakaianModal()">Batal</button>
          <button type="submit" class="btn btn-danger">
            <i class="fa-solid fa-trash-can"></i> Ya, Hapus
          </button>
        </div>
      </form>
    </div>
  </div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<style>
  #pemakaianModal .modal { max-width: 640px; }
  .modal-confirm { max-width: 380px; }
  .modal-confirm-body { text-align: center; padding: 32px 24px 8px; }
  .modal-confirm-icon {
    width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 50%;
    background: #fef2f2; color: #dc2626; display: flex; align-items: center;
    justify-content: center; font-size: 1.5rem;
  }
  .modal-confirm-title { margin: 0 0 8px; font-size: 1.1rem; font-weight: 700; color: #1f2937; }
  .modal-confirm-text { margin: 0; color: #6b7280; font-size: 0.9rem; line-height: 1.5; }
  .modal-confirm-footer { justify-content: center; padding-top: 20px; }
  .btn-danger { background-color: #dc2626; border-color: #dc2626; color: #fff; }
  .btn-danger:hover { background-color: #b91c1c; border-color: #b91c1c; }
  .form-hint {
    display: block;
    margin-top: 6px;
    font-size: 0.75rem;
    line-height: 1;
    color: #9ca3af;
  }
  .form-hint-spacer {
    color: transparent;
  }
  .form-hint.form-error {
    color: #dc2626;
    font-weight: 600;
  }
  #pemakaianForm .form-grid {
    row-gap: 8px;
  }
  #pemakaianForm .form-group {
    margin-bottom: 0;
  }
  /* Baris Liter | Total Harga ditarik lebih rapat ke baris di atasnya */
  #pemakaianForm .form-group-tight {
    margin-top: -4px;
  }

  .form-section-title {
    margin: 0 0 12px;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #6b7280;
  }
  .form-section-divider {
    border: none;
    border-top: 1px solid #e5e7eb;
    margin: 20px 0 16px;
  }

  .radio-group {
    display: flex;
    gap: 16px;
    align-items: center;
    height: 38px;
  }
  .radio-option {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
    color: #374151;
    cursor: pointer;
    font-weight: 400;
  }
  .radio-option input[type="radio"] {
    width: 16px;
    height: 16px;
    cursor: pointer;
  }

  .searchable-select {
    position: relative;
  }
  .searchable-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 2px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    z-index: 50;
  }
  .searchable-dropdown.show {
    display: block;
  }
  .searchable-dropdown-search {
    padding: 8px;
    border-bottom: 1px solid #e5e7eb;
  }
  .searchable-dropdown-search .form-control {
    margin: 0;
    color: #1f2937;
  }
  .searchable-dropdown-search .form-control::placeholder {
    color: #374151;
    opacity: 1;
  }
  .searchable-dropdown-list {
    max-height: 180px;
    overflow-y: auto;
  }
  .searchable-dropdown-item {
    padding: 8px 12px;
    font-size: 0.9rem;
    cursor: pointer;
  }
  .searchable-dropdown-item:hover {
    background: #f3f4f6;
  }
  .searchable-dropdown-empty {
    padding: 8px 12px;
    font-size: 0.85rem;
    color: #9ca3af;
  }
  .kendaraan-input-wrap {
    position: relative;
  }
  #kendaraan_search[readonly] {
    cursor: pointer;
    background: #fff !important;
    color: #1f2937 !important;
    opacity: 1 !important;
    padding-right: 32px;
  }
  #kendaraan_search[readonly]::placeholder {
    color: #374151 !important;
    opacity: 1 !important;
  }
  .kendaraan-arrow {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #6b7280;
    font-size: 0.75rem;
    pointer-events: none;
  }
  .tanggal-alt-input,
  .tanggal-alt-input[readonly] {
    cursor: pointer !important;
    background-color: #fff !important;
    color: #1f2937 !important;
    opacity: 1 !important;
  }

  /* Samakan padding tiap sel tabel Input Data, termasuk jarak tepi kolom
     pertama (No) & terakhir (Aksi) ke garis tabel. */
  .app-sales-table th,
  .app-sales-table td {
    padding-left: 16px !important;
    padding-right: 16px !important;
  }
  .app-sales-table th:first-child,
  .app-sales-table td:first-child {
    padding-left: 20px !important;
  }
  .app-sales-table th:last-child,
  .app-sales-table td:last-child {
    padding-right: 20px !important;
  }

  /* === Toolbar search & filter (di dalam card-body, di atas tabel) === */
  .table-toolbar {
    padding: 14px 20px;
    border-bottom: 1px solid #e5e7eb;
    background: #fafafa;
  }

  #bbmFilterForm {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    min-width: 0;
  }

  .toolbar-search {
    position: relative;
    flex: 1 1 240px;
    max-width: 320px;
  }

  .toolbar-search i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 0.85rem;
    pointer-events: none;
  }

  .toolbar-search .form-control {
    width: 100%;
    padding-left: 34px;
  }

  .toolbar-select {
    flex: 0 1 190px;
    max-width: 220px;
  }

  @media (max-width: 768px) {
    .toolbar-search,
    .toolbar-select {
      flex: 1 1 100%;
      max-width: 100%;
    }
  }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script>
  // Riwayat harga BBM (urut tanggal_berlaku terbaru dulu). Harga sekarang tergantung
  // TANGGAL TRANSAKSI + JENIS BBM (bukan cuma jenis doang seperti dulu).
  const hargaBbmList = @json($hargaBbmList);

  // Daftar kendaraan buat combobox pencarian - label cuma plat + jenis, tanpa "Unit ..."
  const kendaraanList = @json($kendaraans->map(fn($k) => [
    'id'    => $k->id,
    'label' => $k->plat_nomor . ' (' . $k->nama_jenis . ')',
  ]));

  function cariHargaBbm(tanggal, jenis) {
    if (!tanggal || !jenis) return null;
    const row = hargaBbmList.find(function(h) { return h.tanggal_berlaku <= tanggal; });
    if (!row) return null;
    const nilai = row['harga_' + jenis];
    return (nilai === undefined || nilai === null) ? null : nilai;
  }

  // === Sinkron dua arah Liter <-> Total Harga ===
  // lastEdited mencatat field mana yang terakhir diedit user, jadi saat harga
  // berubah (tanggal/jenis BBM ganti) yang dihitung ulang adalah field LAINNYA.
  let lastEdited = 'liter';

  // Saat modal baru dibuka (tambah/edit), nilai liter & rp dari DB dipertahankan
  // apa adanya - sinkronisasi otomatis DIHENTIKAN dulu lewat flag ini, supaya rp
  // manual yang tersimpan nggak ketimpa liter x harga (selisih pembulatan).
  let initMode = false;

  function hargaPerLiterAktif() {
    return cariHargaBbm(document.getElementById('tanggal').value,
                        document.getElementById('jenis_bbm').value);
  }

  // Liter -> Total Harga. Total = liter x harga per liter (2 desimal).
  function sinkronTotalDariLiter() {
    const harga = hargaPerLiterAktif();
    const input = document.getElementById('total_harga');
    if (harga === null || harga <= 0) { input.value = ''; return; }

    const liter = parseFloat((document.getElementById('liter').value || '').replace(',', '.')) || 0;
    const total = Math.round(liter * harga * 100) / 100;
    input.value = total > 0 ? Number(total.toFixed(0)).toLocaleString('id-ID') : '';
  }

  // Total Harga (manual) -> Liter. Liter = total / harga, dibulatkan 3 desimal.
  function sinkronLiterDariTotal() {
    const harga = hargaPerLiterAktif();
    const totalDigits = document.getElementById('total_harga').value.replace(/[^\d]/g, '');
    const literInput = document.getElementById('liter');
    if (harga === null || harga <= 0 || !totalDigits) {
      hideTotalHargaError();
      return;
    }

    const liter = Math.round((Number(totalDigits) / harga) * 1000) / 1000;
    const integerPart = Math.floor(liter).toString();

    // Batas mask Liter: maks 2 angka di depan koma. Kalau melanggar, tampilkan
    // error Total Harga dan liter TIDAK diubah.
    if (integerPart.length > 2) {
      showTotalHargaError();
      return;
    }

    hideTotalHargaError();
    const literValue = liter.toFixed(3).replace('.', ',').replace(/,?0+$/, '');
    if (literValue === '' || literValue === ',') return;
    literInput.value = literValue;
    literInput.dataset.prevValid = literValue;
    hideLiterError();
  }

  function showTotalHargaError() {
    document.getElementById('totalHargaError').style.display = 'block';
  }

  function hideTotalHargaError() {
    document.getElementById('totalHargaError').style.display = 'none';
  }

  function renderKendaraanDropdown(filter) {
    const list = document.getElementById('kendaraanDropdownList');
    const term = filter.toLowerCase();
    const filtered = kendaraanList.filter(function(k) { return k.label.toLowerCase().includes(term); });

    list.innerHTML = '';
    if (!filtered.length) {
      list.innerHTML = '<div class="searchable-dropdown-empty">Kendaraan tidak ditemukan</div>';
    } else {
      filtered.forEach(function(k) {
        const item = document.createElement('div');
        item.className = 'searchable-dropdown-item';
        item.textContent = k.label;
        item.addEventListener('mousedown', function(e) {
          e.preventDefault();
          document.getElementById('kendaraan_id').value = k.id;
          document.getElementById('kendaraan_search').value = k.label;
          document.getElementById('kendaraanDropdown').classList.remove('show');
        });
        list.appendChild(item);
      });
    }
  }

  function openKendaraanDropdown() {
    const dropdownSearch = document.getElementById('kendaraan_dropdown_search');
    dropdownSearch.value = '';
    renderKendaraanDropdown('');
    document.getElementById('kendaraanDropdown').classList.add('show');
    dropdownSearch.focus();
  }

  function setKendaraanById(id) {
    const found = kendaraanList.find(function(k) { return String(k.id) === String(id); });
    document.getElementById('kendaraan_id').value = id || '';
    document.getElementById('kendaraan_search').value = found ? found.label : '';
  }

  let tanggalPicker;

  document.addEventListener('DOMContentLoaded', function() {
    // Tanggal Pengisian: user lihat DD/MM/YYYY, tapi value asli yang dikirim
    // ke server tetap YYYY-MM-DD (dateFormat) biar validasi backend gak berubah.
    tanggalPicker = flatpickr('#tanggal', {
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'd/m/Y',
      altInputClass: 'form-control tanggal-alt-input',
      allowInput: false,
      onChange: function() {
        updateHargaPerLiterDisplay();
      },
    });

    const overlay = document.getElementById('pemakaianModal');
    const deleteOverlay = document.getElementById('deletePemakaianModal');

    overlay.addEventListener('click', function(e) { if (e.target === overlay) closePemakaianModal(); });
    deleteOverlay.addEventListener('click', function(e) { if (e.target === deleteOverlay) closeDeletePemakaianModal(); });

    // === Search & Filter (server-side, all pages) ===
    const bbmFilterForm = document.getElementById('bbmFilterForm');
    const bbmSearchInput = document.getElementById('bbmSearchInput');
    let bbmSearchTimer = null;

    if (bbmFilterForm && bbmSearchInput) {
      bbmSearchInput.addEventListener('input', function() {
        clearTimeout(bbmSearchTimer);
        bbmSearchTimer = setTimeout(function() {
          bbmFilterForm.submit();
        }, 400);
      });

      ['bbmFilterJenisKendaraan', 'bbmFilterKendaraan', 'bbmFilterJenis', 'bbmFilterLokasi'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', function() { bbmFilterForm.submit(); });
      });

      @if(request('search'))
        // Kembalikan fokus + kursor ke akhir setelah reload (nyaman ngetik berlanjut)
        bbmSearchInput.focus();
        const searchLen = bbmSearchInput.value.length;
        bbmSearchInput.setSelectionRange(searchLen, searchLen);
      @endif
    }

    // Tombol Refresh: hitung ulang Jumlah semua baris berdasarkan Harga BBM yang
    // berlaku sekarang. Server yang nentuin baris mana yang benar-benar berubah
    // (lihat PemakaianBbmController::refreshHarga), di sini cuma kasih feedback
    // loading biar user nggak klik berkali-kali sambil nunggu.
    const refreshHargaForm = document.getElementById('refreshHargaForm');
    refreshHargaForm.addEventListener('submit', function() {
      const btn = document.getElementById('btnRefreshHarga');
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghitung ulang...';
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') { closePemakaianModal(); closeDeletePemakaianModal(); }
    });

    const serviceOliInput = document.getElementById('service_oli');
    const jasaInput = document.getElementById('jasa');
    const totalHargaInput = document.getElementById('total_harga');

    serviceOliInput.addEventListener('input', function() { formatRupiah(serviceOliInput); });
    jasaInput.addEventListener('input', function() { formatRupiah(jasaInput); });

    // Total Harga diedit manual -> liter otomatis terkonversi (dibulatkan 3 desimal)
    totalHargaInput.addEventListener('input', function() {
      formatRupiah(totalHargaInput);
      lastEdited = 'total';
      sinkronLiterDariTotal();
    });

    document.getElementById('jenis_bbm').addEventListener('change', updateHargaPerLiterDisplay);

    // Liter: pakai KOMA sebagai pemisah desimal.
    // Aturan: maksimal 2 angka di DEPAN koma, maksimal 3 angka di BELAKANG koma.
    // Kalau user coba ketik lebih dari itu, karakter yang bikin melanggar DITOLAK
    // (input balik ke value terakhir yang masih valid) dan muncul pesan error.
    document.getElementById('liter').addEventListener('input', function() {
      const prevValid = this.dataset.prevValid || '';
      let v = this.value.replace(/[^0-9,]/g, '');

      const commaCount = (v.match(/,/g) || []).length;
      const firstComma = v.indexOf(',');
      const integerPart = firstComma === -1 ? v : v.slice(0, firstComma);
      const decimalPart = firstComma === -1 ? '' : v.slice(firstComma + 1);

      const valid = commaCount <= 1 && integerPart.length <= 2 && decimalPart.length <= 3;

      if (!valid) {
        this.value = prevValid;
        showLiterError();
      } else {
        hideLiterError();
        this.dataset.prevValid = v;
        this.value = v;
      }

      // Liter berubah -> Total Harga ikut terhitung ulang (otomatis)
      lastEdited = 'liter';
      sinkronTotalDariLiter();
    });

    const kendaraanSearch = document.getElementById('kendaraan_search');
    kendaraanSearch.addEventListener('click', openKendaraanDropdown);

    document.getElementById('kendaraan_dropdown_search').addEventListener('input', function() {
      renderKendaraanDropdown(this.value);
    });

    document.addEventListener('click', function(e) {
      if (!document.getElementById('kendaraanSelectWrap').contains(e.target)) {
        document.getElementById('kendaraanDropdown').classList.remove('show');
      }
    });

    const pemakaianForm = document.getElementById('pemakaianForm');
    pemakaianForm.addEventListener('submit', function(e) {
      // Cegah submit kalau harga BBM untuk tanggal & jenis yang dipilih belum ada
      // di Master Data BBM
      const tanggalCek = document.getElementById('tanggal').value;
      const jenisCek = document.getElementById('jenis_bbm').value;
      const hargaCek = cariHargaBbm(tanggalCek, jenisCek);

      if (hargaCek === null) {
        e.preventDefault();
        e.stopImmediatePropagation();
        document.getElementById('hargaError').style.display = 'block';
        document.getElementById('hargaHint').style.display = 'none';
        document.getElementById('harga_per_liter_display').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
      }

      // Cegah submit kalau Total Harga manual menghasilkan Liter melebihi batas
      if (document.getElementById('totalHargaError').style.display === 'block') {
        e.preventDefault();
        e.stopImmediatePropagation();
        totalHargaInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
      }

      serviceOliInput.value = serviceOliInput.value.replace(/[^\d]/g, '');
      jasaInput.value = jasaInput.value.replace(/[^\d]/g, '');
      // Total Harga dikirim sebagai angka mentah tanpa format ribuan
      totalHargaInput.value = totalHargaInput.value.replace(/[^\d]/g, '');

      // Kirim ke server pakai titik (format numerik standar), tampilan tetap koma
      const literInput = document.getElementById('liter');
      literInput.value = literInput.value.replace(',', '.');
    });

    @if($edit || $errors->any())
      initMode = true;
      document.getElementById('pemakaianModal').classList.add('show');
      formatRupiah(serviceOliInput);
      formatRupiah(jasaInput);
      formatRupiah(totalHargaInput);
      lastEdited = 'liter';
      updateHargaPerLiterDisplay();
      setKendaraanById(document.getElementById('kendaraan_id').value);
      document.getElementById('liter').dataset.prevValid = document.getElementById('liter').value;
      hideTotalHargaError();
      initMode = false;
    @endif
  });

  function updateHargaPerLiterDisplay() {
    const tanggal = document.getElementById('tanggal').value;
    const jenis = document.getElementById('jenis_bbm').value;
    const display = document.getElementById('harga_per_liter_display');
    const hargaError = document.getElementById('hargaError');
    const hargaHint = document.getElementById('hargaHint');

    const harga = cariHargaBbm(tanggal, jenis);
    if (harga !== null) {
      display.value = `Rp ${Number(harga).toLocaleString('id-ID')}`;
      hargaError.style.display = 'none';
      hargaHint.style.display = 'block';
    } else if (tanggal && jenis) {
      display.value = 'Belum ada harga untuk tanggal ini';
      hargaError.style.display = 'block';
      hargaHint.style.display = 'none';
    } else {
      display.value = '';
      hargaError.style.display = 'none';
      hargaHint.style.display = 'block';
    }

    // Harga berganti (tanggal/jenis BBM diganti) -> hitung ulang field yang
    // BUKAN acuan terakhir, supaya input manual user tidak hilang percuma.
    if (initMode) return;

    const hargaBaru = cariHargaBbm(tanggal, jenis);
    if (hargaBaru !== null && hargaBaru > 0) {
      if (lastEdited === 'total') {
        sinkronLiterDariTotal();
      } else {
        sinkronTotalDariLiter();
      }
    } else {
      hideTotalHargaError();
    }
  }

  function showLiterError() {
    document.getElementById('literError').style.display = 'block';
    document.getElementById('literHint').style.display = 'none';
  }

  function hideLiterError() {
    document.getElementById('literError').style.display = 'none';
    document.getElementById('literHint').style.display = 'block';
  }

  function formatRupiah(input) {
    const digits = input.value.replace(/[^\d]/g, '');
    input.value = digits ? Number(digits).toLocaleString('id-ID') : '';
  }

  function pfTodayDateString() {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  function openAddPemakaian() {
    initMode = true;
    const form = document.getElementById('pemakaianForm');
    form.reset();
    setBuktiBbmTersimpan('');
    form.action = '{{ route('pemakaian-bbm.store') }}';
    document.getElementById('pemakaianMethod').value = '';
    document.getElementById('pemakaianModalTitle').textContent = 'Tambah Pemakaian BBM';

    tanggalPicker.setDate(pfTodayDateString(), true);
    setKendaraanById('');
    updateHargaPerLiterDisplay();

    const literInputAdd = document.getElementById('liter');
    literInputAdd.value = '';
    literInputAdd.dataset.prevValid = '';
    hideLiterError();

    document.getElementById('total_harga').value = '';
    hideTotalHargaError();
    lastEdited = 'liter';

    document.getElementById('service_oli').value = '0';
    document.getElementById('jasa').value = '0';
    formatRupiah(document.getElementById('service_oli'));
    formatRupiah(document.getElementById('jasa'));

    document.getElementById('pemakaianModal').classList.add('show');
    initMode = false;
  }

  function openEditPemakaian(btn) {
    initMode = true;
    const form = document.getElementById('pemakaianForm');
    form.reset();
    setBuktiBbmTersimpan(btn.dataset.buktiBbmUrl || '');
    form.action = '{{ route('pemakaian-bbm.update', '__ID__') }}'.replace('__ID__', btn.dataset.id);
    document.getElementById('pemakaianMethod').value = 'PUT';
    tanggalPicker.setDate(btn.dataset.tanggal, true);
    setKendaraanById(btn.dataset.kendaraanId);

    const lokasiRadio = document.querySelector('input[name="lokasi_pembelian"][value="' + btn.dataset.lokasiPembelian + '"]');
    if (lokasiRadio) lokasiRadio.checked = true;

    // dataset.liter datang dari DB pakai titik (mis. "12.500") - tampilkan pakai koma
    const literInputEdit = document.getElementById('liter');
    const literValueEdit = String(btn.dataset.liter || '').replace('.', ',');
    literInputEdit.value = literValueEdit;
    literInputEdit.dataset.prevValid = literValueEdit;
    hideLiterError();

    // Total Harga (rp) datang dari DB pakai titik - tampilan format ribuan
    const totalHargaEdit = document.getElementById('total_harga');
    totalHargaEdit.value = String(btn.dataset.rp || '').replace(/[^\d]/g, '');
    formatRupiah(totalHargaEdit);
    hideTotalHargaError();
    lastEdited = 'liter';

    document.getElementById('service_oli').value = btn.dataset.serviceOli;
    document.getElementById('jasa').value = btn.dataset.jasa;
    formatRupiah(document.getElementById('service_oli'));
    formatRupiah(document.getElementById('jasa'));
    // Set this after resetting the form and restoring the other fields so the
    // saved fuel type cannot fall back to the select's default option.
    document.getElementById('jenis_bbm').value = btn.dataset.jenisBbm || '';
    updateHargaPerLiterDisplay();
    document.getElementById('pemakaianModalTitle').textContent = 'Edit Pemakaian BBM';
    document.getElementById('pemakaianModal').classList.add('show');
    initMode = false;
  }

  function setBuktiBbmTersimpan(url) {
    const buktiWrap = document.getElementById('buktiBbmTersimpan');
    const buktiLink = document.getElementById('buktiBbmTersimpanLink');
    buktiLink.href = url || '#';
    buktiWrap.style.display = url ? 'block' : 'none';
  }

  function closePemakaianModal() {
    document.getElementById('pemakaianModal').classList.remove('show');
    hideLiterError();
    hideTotalHargaError();
  }

  function openDeletePemakaian(btn) {
    const form = document.getElementById('deletePemakaianForm');
    form.action = '{{ route('pemakaian-bbm.destroy', '__ID__') }}'.replace('__ID__', btn.dataset.id);
    document.getElementById('deletePemakaianModal').classList.add('show');
  }

  function closeDeletePemakaianModal() {
    document.getElementById('deletePemakaianModal').classList.remove('show');
  }
</script>
@endpush