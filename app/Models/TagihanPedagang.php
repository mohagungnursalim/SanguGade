<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanPedagang extends Model
{
    use HasFactory;

    protected $table = 'tagihan_pedagangs';

    protected $fillable = [
        'pedagang_id',
        'pasar_id',
        'tahun',
        'bulan',
        'nominal_tagihan',
        'nominal_dibayar',
        'status',
        'tanggal_bayar',
        'metode_pembayaran',
        'nomor_kuitansi',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'nominal_tagihan' => 'float',
        'nominal_dibayar' => 'float',
        'tanggal_bayar' => 'date:Y-m-d',
    ];

    public function pedagang(): BelongsTo
    {
        return $this->belongsTo(Pedagang::class, 'pedagang_id')->withTrashed();
    }

    public function pasar(): BelongsTo
    {
        return $this->belongsTo(Pasar::class, 'pasar_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getSisaTagihanAttribute(): float
    {
        return max(0.0, (float) $this->nominal_tagihan - (float) $this->nominal_dibayar);
    }
}

