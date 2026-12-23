<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuanConversionLog extends Model
{
    public $timestamps = false;

    protected $table = 'satuan_conversion_logs';

    protected $fillable = [
        'id_barang', 'kd_barang', 'nm_barang',
        'satuan_lama', 'satuan_baru', 'konversi_lama', 'konversi_baru',
        'jumlah_trkasir_detail', 'jumlah_trbmasuk_detail', 'jumlah_batch',
        'snapshot_barang', 'snapshot_trkasir_detail', 'snapshot_trbmasuk_detail', 'snapshot_batch',
        'id_admin', 'nama_admin', 'created_at',
    ];

    protected $casts = [
        'snapshot_barang' => 'array',
        'snapshot_trkasir_detail' => 'array',
        'snapshot_trbmasuk_detail' => 'array',
        'snapshot_batch' => 'array',
        'created_at' => 'datetime',
    ];
}
