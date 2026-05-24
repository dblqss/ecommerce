<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class StatisticController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Statistik Bulanan
    |--------------------------------------------------------------------------
    */

    public function monthly()
    {
        $statistics = Order::select(
                DB::raw('YEAR(tanggal) as tahun'),
                DB::raw('MONTH(tanggal) as bulan'),
                DB::raw('COUNT(id) as jumlah_transaksi'),
                DB::raw('SUM(total_harga) as total_pendapatan')
            )
            ->groupBy(
                DB::raw('YEAR(tanggal)'),
                DB::raw('MONTH(tanggal)')
            )
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->get();

        return response()->json([
            'message' => 'Statistik bulanan berhasil diambil',
            'data' => $statistics
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Statistik Tahunan
    |--------------------------------------------------------------------------
    */

    public function yearly()
    {
        $statistics = Order::select(
                DB::raw('YEAR(tanggal) as tahun'),
                DB::raw('COUNT(id) as jumlah_transaksi'),
                DB::raw('SUM(total_harga) as total_pendapatan')
            )
            ->groupBy(
                DB::raw('YEAR(tanggal)')
            )
            ->orderBy('tahun', 'desc')
            ->get();

        return response()->json([
            'message' => 'Statistik tahunan berhasil diambil',
            'data' => $statistics
        ]);
    }
}