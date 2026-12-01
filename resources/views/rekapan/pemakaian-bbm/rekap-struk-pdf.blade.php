<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Rekap Struk BBM</title>
  <style>
    @page { margin: 22px 30px; }
    body { font-family: Arial, sans-serif; font-size: 10px; color: #111; }

    .doc-header table { width: 100%; border-collapse: collapse; }
    .doc-header .logo-cell { width: 20%; text-align: left; vertical-align: middle; }
    .doc-header .logo-cell img { height: 42px; width: auto; display: block; }
    .doc-header .title-cell { text-align: center; vertical-align: middle; }

    .doc-title { font-size: 15px; font-weight: bold; margin: 0; }
    .doc-plat { font-size: 11px; font-weight: bold; margin: 4px 0 0; }
    .doc-periode { font-size: 11px; font-weight: bold; margin: 2px 0 10px; }

    table.grid { width: 100%; border-collapse: collapse; margin-top: 4px; }
    table.grid th, table.grid td { border: 1px solid #333; padding: 4px 6px; font-size: 10px; }
    table.grid thead th { background: #d9e2f3; text-align: center; font-weight: bold; }
    .c { text-align: center; }

    .foto-section { margin-top: 14px; page-break-inside: avoid; }
    .foto-title { font-weight: bold; font-size: 10px; margin-bottom: 6px; }
    table.foto-group { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 8px; page-break-inside: avoid; }
    table.foto-group td { border: 1px solid #333; padding: 4px 5px; font-size: 9px; word-wrap: break-word; overflow-wrap: break-word; }
    table.foto-group td.foto-label-cell { background: #d9e2f3; font-weight: bold; text-align: center; }
    table.foto-group td.foto-cell { text-align: center; vertical-align: middle; }
    table.foto-group td.foto-cell img { max-width: {{ $fotoLebarMm }}mm; max-height: {{ $fotoTinggiMm }}mm; width: auto; height: auto; display: block; margin: 0 auto; border: 1px solid #888; }
    .foto-empty { color: #888; text-align: center; font-style: italic; }
  </style>
</head>
<body>

  <div class="doc-header">
    <table>
      <tr>
        <td class="logo-cell">
          @if(file_exists(public_path('images/logo-pln2.png')))
            <img src="{{ public_path('images/logo-pln2.png') }}" alt="Logo PLN">
          @endif
        </td>
        <td class="title-cell">
          <div class="doc-title">REKAP STRUK BBM</div>
          <div class="doc-plat">Plat Nomor : {{ $platNomor }}</div>
          <div class="doc-periode">Periode {{ $periodeLabel }} &middot; Lokasi : {{ $lokasiLabel ?? 'Semua Lokasi' }}</div>
        </td>
        <td class="logo-cell"></td>
      </tr>
    </table>
  </div>

  <table class="grid">
    <thead>
      <tr>
        <th style="width: 10%;">No.</th>
        <th style="width: 40%;">Plat Nomor</th>
        <th style="width: 50%;">Tanggal Pengisian</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rows as $row)
        <tr>
          <td class="c">{{ $row['no'] }}</td>
          <td>{{ $row['plat_nomor'] }}</td>
          <td class="c">{{ $row['tanggal'] }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="3" class="c">Tidak ada data pada periode ini.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  @php
    $barisFoto = collect($rows)
        ->filter(fn ($row) => !empty($row['bukti_path']) && !empty($row['is_image']))
        ->values();

    // Lebar area cetak A4 portrait setelah margin kiri/kanan 30px.
    $lebarAreaFotoMm = 194.0;
    $ruangSlotMm = 5.0;
    $fotoPerBaris = max(1, min(4, (int) floor($lebarAreaFotoMm / ($fotoLebarMm + $ruangSlotMm))));
  @endphp

  <div class="foto-section">
    <div class="foto-title">Foto Struk :</div>

    @if($barisFoto->count())
      @foreach($barisFoto->chunk($fotoPerBaris) as $chunk)
        @php
          $chunkRows = $chunk->values();
          $slotWidth = round(100 / $fotoPerBaris, 4);
        @endphp
        <table class="foto-group">
          <tr>
            @for($slot = 0; $slot < $fotoPerBaris; $slot++)
              @php($fotoRow = $chunkRows[$slot] ?? null)
              @if($fotoRow)
                <td class="foto-label-cell" style="width: {{ $slotWidth }}%;">
                  {{ $fotoRow['no'] }}. {{ $fotoRow['plat_nomor'] }} - {{ $fotoRow['tanggal'] }}
                </td>
              @else
                <td style="border:none; width: {{ $slotWidth }}%;"></td>
              @endif
            @endfor
          </tr>
          <tr>
            @for($slot = 0; $slot < $fotoPerBaris; $slot++)
              @php($fotoRow = $chunkRows[$slot] ?? null)
              @if($fotoRow)
                <td class="foto-cell" style="width: {{ $slotWidth }}%;">
                  <img src="{{ $fotoRow['bukti_path'] }}" alt="Foto struk">
                </td>
              @else
                <td style="border:none; width: {{ $slotWidth }}%;"></td>
              @endif
            @endfor
          </tr>
        </table>
      @endforeach
    @else
      <div class="foto-empty">Tidak ada foto struk pada periode ini.</div>
    @endif
  </div>

</body>
</html>
