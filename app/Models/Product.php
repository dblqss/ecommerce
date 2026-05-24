<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    public $timestamps = false;

    protected $fillable = [
        'nama_produk',
        'kategori',
        'harga',
        'stok',
        'gambar',
        'deskripsi',
        'status_produk'
    ];

    public function orderDetails()
{
    return $this->hasMany(OrderDetail::class);
}
}