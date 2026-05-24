<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with([
            'user',
            'details.product'
        ])->paginate(10);

        return response()->json([
            'message' => 'Data orders berhasil diambil',
            'data' => $orders
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'metode_pembayaran' => 'required|in:Transfer,COD,E-Wallet',
            'alamat_pengiriman' => 'required|string',
            'catatan' => 'nullable|string',

            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $kodeOrder = 'ORD-' . date('YmdHis');

        $totalHarga = 0;

        $order = Order::create([
            'kode_order' => $kodeOrder,
            'user_id' => $validated['user_id'],
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'status_pembayaran' => 'Pending',
            'status_order' => 'Diproses',
            'total_harga' => 0,
            'alamat_pengiriman' => $validated['alamat_pengiriman'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        foreach ($validated['items'] as $item) {

            $product = Product::find($item['product_id']);

            if (!$product) {
                return response()->json([
                    'message' => 'Produk tidak ditemukan'
                ], 404);
            }

            if ($product->stok < $item['jumlah']) {
                return response()->json([
                    'message' => 'Stok produk ' . $product->nama_produk . ' tidak cukup'
                ], 400);
            }

            $subtotal = $product->harga * $item['jumlah'];

            $totalHarga += $subtotal;

            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $product->harga,
                'subtotal' => $subtotal,
            ]);

            $product->stok -= $item['jumlah'];
            $product->save();
        }

        $order->update([
            'total_harga' => $totalHarga
        ]);

        return response()->json([
            'message' => 'Order berhasil ditambahkan',
            'data' => Order::with([
                'user',
                'details.product'
            ])->find($order->id)
        ], 201);
    }

    public function show(string $id)
    {
        $order = Order::with([
            'user',
            'details.product'
        ])->find($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'message' => 'Detail order',
            'data' => $order
        ]);
    }

    public function update(Request $request, string $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'status_pembayaran' => 'sometimes|required|in:Pending,Lunas,Gagal',
            'status_order' => 'sometimes|required|in:Diproses,Dikirim,Selesai,Dibatalkan',
        ]);

        $order->update($validated);

        return response()->json([
            'message' => 'Order berhasil diupdate',
            'data' => $order
        ]);
    }

    public function destroy(string $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        $order->delete();

        return response()->json([
            'message' => 'Order berhasil dihapus'
        ]);
    }

    public function storeDetail(Request $request, $id)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'jumlah' => 'required|integer|min:1'
        ]);

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        $product = Product::find($validated['product_id']);

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        if ($product->stok < $validated['jumlah']) {
            return response()->json([
                'message' => 'Stok tidak cukup'
            ], 400);
        }

        $subtotal = $product->harga * $validated['jumlah'];

        $detail = OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'jumlah' => $validated['jumlah'],
            'harga_satuan' => $product->harga,
            'subtotal' => $subtotal
        ]);

        $order->total_harga += $subtotal;
        $order->save();

        $product->stok -= $validated['jumlah'];
        $product->save();

        return response()->json([
            'message' => 'Detail transaksi berhasil ditambahkan',
            'data' => $detail
        ], 201);
    }

    public function updateDetail(Request $request, $orderId, $detailId)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'jumlah' => 'required|integer|min:1'
        ]);

        $order = Order::find($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        $detail = OrderDetail::where('order_id', $orderId)
            ->where('id', $detailId)
            ->first();

        if (!$detail) {
            return response()->json([
                'message' => 'Detail transaksi tidak ditemukan'
            ], 404);
        }

        $product = Product::find($validated['product_id']);

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        $subtotal = $product->harga * $validated['jumlah'];

        $detail->update([
            'product_id' => $product->id,
            'jumlah' => $validated['jumlah'],
            'harga_satuan' => $product->harga,
            'subtotal' => $subtotal
        ]);

        $total = OrderDetail::where('order_id', $orderId)
            ->sum('subtotal');

        $order->update([
            'total_harga' => $total
        ]);

        return response()->json([
            'message' => 'Detail transaksi berhasil diupdate',
            'data' => $detail
        ]);
    }
}