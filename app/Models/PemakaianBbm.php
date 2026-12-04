<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PemakaianBbm extends Model
{
    protected $table = 'pemakaian_bbm';

    protected $fillable = [
        'kendaraan_id', 'harga_bbm_id', 'tanggal', 'lokasi_pembelian', 'jenis_bbm',
        'liter', 'rp', 'service_oli', 'jasa', 'jumlah', 'bukti_bbm', 'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class, 'kendaraan_id');
    }

    public function hargaBbm()
    {
        return $this->belongsTo(HargaBbm::class, 'harga_bbm_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getBuktiBbmUrlAttribute(): ?string
    {
        return $this->bukti_bbm
            ? asset('storage-proxy.php') . '?path=' . urlencode($this->bukti_bbm)
            : null;
    }

    public function getBuktiBbmFilePathAttribute(): ?string
    {
        if (! $this->bukti_bbm) {
            return null;
        }

        $path = Storage::disk('public')->path($this->bukti_bbm);

        return is_file($path) ? $path : null;
    }

    public function getBuktiBbmIsImageAttribute(): bool
    {
        if (! $this->bukti_bbm) {
            return false;
        }

        $ext = strtolower(pathinfo($this->bukti_bbm, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }
}
