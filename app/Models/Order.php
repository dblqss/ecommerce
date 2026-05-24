<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'kode_order',
        'user_id',
        'metode_pembayaran',
        'status_pembayaran',
        'status_order',
        'total_harga',
        'alamat_pengiriman',
        'catatan'
    ];

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class);
    }
}