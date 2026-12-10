<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        $customer = $request->user()->customer()->firstOrFail();
        $cart = $request->session()->get('cart', []);

        $productIds = array_keys(is_array($cart) ? $cart : []);
        $products = $productIds !== []
            ? Product::query()->with('inventory')->whereIn('id_product', $productIds)->get()->keyBy('id_product')
            : collect();

        $items = [];
        $totalHarga = 0.0;
        $totalItems = 0;

        foreach ($cart as $productId => $qty) {
            /** @var Product|null $product */
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }
            $stock = (int) ($product->inventory?->jumlah_stok ?? 0);
            $validQty = min((int) $qty, max($stock, 0));
            if ($validQty <= 0) {
                continue;
            }
            $subtotal = $validQty * (float) $product->harga;
            $totalHarga += $subtotal;
            $totalItems += $validQty;
            $items[] = [
                'id_product' => $product->id_product,
                'nama_produk' => $product->nama_produk,
                'harga_satuan' => (float) $product->harga,
                'jumlah' => $validQty,
                'subtotal' => $subtotal,
                'stok_tersedia' => $stock,
            ];
        }

        return Inertia::render('Customer/Cart', [
            'items' => $items,
            'totalHarga' => $totalHarga,
            'totalItems' => $totalItems,
            'defaultAlamat' => $customer->alamat,
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_product' => ['required', 'integer', 'exists:products,id_product'],
            'jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::query()->with('inventory')->findOrFail($data['id_product']);
        $stock = (int) ($product->inventory?->jumlah_stok ?? 0);

        if ($stock <= 0) {
            return back()->with('error', "Stok {$product->nama_produk} sedang habis.");
        }

        $cart = $request->session()->get('cart', []);
        $currentQty = (int) ($cart[$product->id_product] ?? 0);
        $addQty = (int) ($data['jumlah'] ?? 1);
        $newQty = min($currentQty + $addQty, $stock);

        $cart[$product->id_product] = $newQty;
        $request->session()->put('cart', $cart);

        return back()->with('success', "{$product->nama_produk} ditambahkan ke keranjang.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:0'],
        ]);

        $cart = $request->session()->get('cart', []);
        $qty = (int) $data['jumlah'];

        if ($qty === 0) {
            unset($cart[$product->id_product]);
        } else {
            $stock = (int) ($product->inventory?->jumlah_stok ?? 0);
            if ($stock <= 0) {
                unset($cart[$product->id_product]);
                $request->session()->put('cart', $cart);

                return back()->with('error', "Stok {$product->nama_produk} telah habis.");
            }
            $cart[$product->id_product] = min($qty, $stock);
        }

        $request->session()->put('cart', $cart);

        return back();
    }

    public function remove(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id_product]);
        $request->session()->put('cart', $cart);

        return back()->with('success', "{$product->nama_produk} dihapus dari keranjang.");
    }
}
