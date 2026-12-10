<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * @param  array<int, array{id_product: int, jumlah: int}>  $items
     */
    public function createOrderFromItems(
        Customer $customer,
        array $items,
        string $metodePenerimaan,
        ?string $alamatPengiriman = null,
    ): Order {
        if (count($items) === 0) {
            throw ValidationException::withMessages([
                'items' => 'Pesanan wajib memiliki minimal satu produk.',
            ]);
        }

        if ($metodePenerimaan === Order::METODE_DIKIRIM && blank($alamatPengiriman)) {
            throw ValidationException::withMessages([
                'alamat_pengiriman' => 'Alamat pengiriman wajib diisi untuk metode Dikirim.',
            ]);
        }

        // Gabungkan item dengan id_product yang sama.
        $normalized = [];
        foreach ($items as $item) {
            $productId = (int) ($item['id_product'] ?? 0);
            $qty = (int) ($item['jumlah'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Jumlah produk harus lebih besar dari nol.',
                ]);
            }
            $normalized[$productId] = ($normalized[$productId] ?? 0) + $qty;
        }
        ksort($normalized);

        return DB::transaction(function () use ($customer, $normalized, $metodePenerimaan, $alamatPengiriman): Order {
            $productIds = array_keys($normalized);
            $products = Product::query()
                ->whereIn('id_product', $productIds)
                ->orderBy('id_product')
                ->get()
                ->keyBy('id_product');

            $inventories = Inventory::query()
                ->whereIn('id_product', $productIds)
                ->orderBy('id_product')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_product');

            $totalHarga = 0.0;
            $preparedItems = [];

            foreach ($normalized as $productId => $qty) {
                /** @var Product|null $product */
                $product = $products->get($productId);
                /** @var Inventory|null $inventory */
                $inventory = $inventories->get($productId);

                if (! $product || ! $inventory) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu produk tidak ditemukan.',
                    ]);
                }

                if ($inventory->jumlah_stok < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->nama_produk} tidak mencukupi (tersisa {$inventory->jumlah_stok}).",
                    ]);
                }

                $hargaSatuan = (float) $product->harga;
                $subtotal = $qty * $hargaSatuan;
                $totalHarga += $subtotal;

                $preparedItems[] = [
                    'id_product' => $productId,
                    'jumlah' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ];
            }

            $order = Order::create([
                'id_customer' => $customer->id_customer,
                'tanggal_order' => now(),
                'total_harga' => $totalHarga,
                'status_order' => Order::STATUS_MENUNGGU_PEMBAYARAN,
                'metode_penerimaan' => $metodePenerimaan,
            ]);

            foreach ($preparedItems as $line) {
                OrderItem::create([
                    'id_order' => $order->id_order,
                    ...$line,
                ]);
            }

            // CATATAN IMPLEMENTASI #5: buat shipments hanya untuk metode_penerimaan = 'dikirim'.
            if ($metodePenerimaan === Order::METODE_DIKIRIM) {
                Shipment::create([
                    'id_order' => $order->id_order,
                    'alamat_pengiriman' => trim((string) $alamatPengiriman),
                    'status_pengiriman' => Shipment::STATUS_MENUNGGU_PENGIRIMAN,
                ]);
            }

            return $order->load(['items.product', 'shipment']);
        });
    }
}
