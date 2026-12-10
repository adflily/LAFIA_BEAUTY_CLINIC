<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\LafiaClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderInventoryAndShipmentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LafiaClinicSeeder::class);
    }

    public function test_checkout_requires_non_empty_cart(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();

        $response = $this->actingAs($nadia)->post('/orders', [
            'metode_penerimaan' => Order::METODE_AMBIL_DI_KLINIK,
        ]);

        $response->assertSessionHasErrors('items');
    }

    public function test_order_pickup_does_not_create_shipment_and_deducts_stock_only_after_payment(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $serum = Product::where('nama_produk', 'Brightening Serum')->with('inventory')->firstOrFail();
        $initialStock = $serum->inventory->jumlah_stok;

        $this->actingAs($nadia)->post('/cart/add', [
            'id_product' => $serum->id_product,
            'jumlah' => 2,
        ]);

        $orderRes = $this->actingAs($nadia)->post('/orders', [
            'metode_penerimaan' => Order::METODE_AMBIL_DI_KLINIK,
        ]);

        $order = Order::orderByDesc('id_order')->firstOrFail();
        $orderRes->assertRedirect("/orders/{$order->id_order}/pay");

        // Stok BELUM berkurang sebelum pembayaran lunas, dan shipment tidak dibuat untuk ambil_di_klinik.
        $this->assertSame($initialStock, $serum->inventory->fresh()->jumlah_stok);
        $this->assertNull($order->shipment);

        // Setelah pembayaran sandbox lunas, stok berkurang dan status order menjadi diproses.
        $this->actingAs($nadia)->post("/orders/{$order->id_order}/pay", [
            'metode_pembayaran' => Payment::METODE_QRIS,
            'sandbox_outcome' => 'success',
        ])->assertRedirect('/orders');

        $this->assertSame($initialStock - 2, $serum->inventory->fresh()->jumlah_stok);
        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_order);
    }

    public function test_order_delivery_creates_shipment_and_refund_restores_stock(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $admin = User::where('email', 'admin@lafia.id')->firstOrFail();
        $wash = Product::where('nama_produk', 'Gentle Facial Wash')->with('inventory')->firstOrFail();
        $initialStock = $wash->inventory->jumlah_stok;

        $this->actingAs($nadia)->post('/cart/add', [
            'id_product' => $wash->id_product,
            'jumlah' => 3,
        ]);

        $this->actingAs($nadia)->post('/orders', [
            'metode_penerimaan' => Order::METODE_DIKIRIM,
            'alamat_pengiriman' => 'Jl. Pengayoman No. 99, Makassar',
        ]);

        $order = Order::with('shipment')->orderByDesc('id_order')->firstOrFail();
        $this->assertNotNull($order->shipment);
        $this->assertSame('Jl. Pengayoman No. 99, Makassar', $order->shipment->alamat_pengiriman);

        $this->actingAs($nadia)->post("/orders/{$order->id_order}/pay", [
            'metode_pembayaran' => Payment::METODE_TRANSFER,
            'sandbox_outcome' => 'success',
        ]);

        $this->assertSame($initialStock - 3, $wash->inventory->fresh()->jumlah_stok);

        $payment = $order->fresh('payment')->payment;
        $this->actingAs($admin)->post("/admin/payments/{$payment->id_payment}/refund");

        $this->assertSame(Payment::STATUS_REFUND, $payment->fresh()->status_pembayaran);
        $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status_order);
        $this->assertSame($initialStock, $wash->inventory->fresh()->jumlah_stok);
    }
}
