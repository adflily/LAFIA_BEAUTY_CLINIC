<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with('inventory')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama_produk', 'ilike', "%{$search}%")
                        ->orWhere('deskripsi', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('id_product')
            ->get()
            ->map(fn (Product $p): array => [
                'id_product' => $p->id_product,
                'nama_produk' => $p->nama_produk,
                'deskripsi' => $p->deskripsi,
                'harga' => (float) $p->harga,
                'jumlah_stok' => (int) ($p->inventory?->jumlah_stok ?? 0),
            ]);

        return Inertia::render('Customer/Products', [
            'products' => $products,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
