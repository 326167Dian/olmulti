<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMovementLog extends Model
{
    protected $table = 'stok_movement_log';
    public $timestamps = false;

    protected $fillable = [
        'id_barang',
        'kd_barang',
        'nm_barang',
        'stok_sebelum',
        'stok_sesudah',
        'selisih',
        'kd_transaksi',
        'modul_sumber',
        'id_admin',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];
}
