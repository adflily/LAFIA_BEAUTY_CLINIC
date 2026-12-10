<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()
            ->with('inventory')
            ->orderBy('id_product')
            ->get()
            ->map(fn (Product $p): array => [
                'id_product' => $p->id_product,
                'id_inventory' => $p->inventory?->id_inventory,
                'nama_produk' => $p->nama_produk,
                'deskripsi' => $p->deskripsi ?? '',
                'harga' => (float) $p->harga,
                'jumlah_stok' => (int) ($p->inventory?->jumlah_stok ?? 0),
                'stok_minimum' => (int) ($p->inventory?->stok_minimum ?? 5),
                'keterangan' => $p->inventory?->stockStatus() ?? 'stok habis',
            ])->values();

        return Inertia::render('Admin/Products', [
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'max:120', 'unique:products,nama_produk'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'numeric', 'min:0'],
            'jumlah_stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data): void {
            $product = Product::create([
                'nama_produk' => trim($data['nama_produk']),
                'deskripsi' => $data['deskripsi'] ? trim($data['deskripsi']) : null,
                'harga' => $data['harga'],
            ]);

            Inventory::create([
                'id_product' => $product->id_product,
                'jumlah_stok' => (int) $data['jumlah_stok'],
                'stok_minimum' => (int) $data['stok_minimum'],
            ]);
        });

        return back()->with('success', "Produk {$data['nama_produk']} berhasil ditambahkan.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'nama_produk' => [
                'required',
                'string',
                'max:120',
                Rule::unique('products', 'nama_produk')->ignore($product->id_product, 'id_product'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'numeric', 'min:0'],
            'jumlah_stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($product, $data): void {
            $product->update([
                'nama_produk' => trim($data['nama_produk']),
                'deskripsi' => $data['deskripsi'] ? trim($data['deskripsi']) : null,
                'harga' => $data['harga'],
            ]);

            Inventory::updateOrCreate(
                ['id_product' => $product->id_product],
                [
                    'jumlah_stok' => (int) $data['jumlah_stok'],
                    'stok_minimum' => (int) $data['stok_minimum'],
                ],
            );
        });

        return back()->with('success', "Produk {$product->nama_produk} berhasil diperbarui.");
    }

    public function restock(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'tambah_stok' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $inventory->increment('jumlah_stok', (int) $data['tambah_stok']);

        return back()->with('success', 'Stok produk berhasil ditambahkan.');
    }
}
