<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderShipmentController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReservationQueueController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\TreatmentController as AdminTreatmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ProductController as CustomerProductController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\ReservationController;
use App\Http\Controllers\Customer\TreatmentController as CustomerTreatmentController;
use App\Http\Controllers\Doctor\DoctorController;
use App\Http\Controllers\Therapist\TherapistController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user()->loadMissing('role');

        return redirect($user->homePath());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ============================================================
// PELANGGAN ROUTES
// ============================================================
Route::middleware(['auth', 'role:Pelanggan'])->group(function (): void {
    Route::get('/treatments', [CustomerTreatmentController::class, 'index'])->name('customer.treatments.index');
    Route::get('/treatments/{treatment}/schedules', [CustomerTreatmentController::class, 'schedules'])->name('customer.treatments.schedules');

    Route::get('/reservations', [ReservationController::class, 'index'])->name('customer.reservations.index');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('customer.reservations.store');
    Route::get('/reservations/{reservation}/pay', [ReservationController::class, 'showPay'])->name('customer.reservations.pay.show');
    Route::post('/reservations/{reservation}/pay', [ReservationController::class, 'processPay'])->name('customer.reservations.pay.process');
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('customer.reservations.cancel');

    Route::get('/products', [CustomerProductController::class, 'index'])->name('customer.products.index');

    Route::get('/cart', [CartController::class, 'index'])->name('customer.cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('customer.cart.add');
    Route::patch('/cart/{product}', [CartController::class, 'update'])->name('customer.cart.update');
    Route::delete('/cart/{product}', [CartController::class, 'remove'])->name('customer.cart.remove');

    Route::get('/orders', [OrderController::class, 'index'])->name('customer.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('customer.orders.store');
    Route::get('/orders/{order}/pay', [OrderController::class, 'showPay'])->name('customer.orders.pay.show');
    Route::post('/orders/{order}/pay', [OrderController::class, 'processPay'])->name('customer.orders.pay.process');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('customer.profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('customer.profile.update');
});

// ============================================================
// ADMIN & PETUGAS KLINIK OPERATIONAL ROUTES
// ============================================================
Route::prefix('admin')->middleware(['auth', 'role:Admin,Petugas Klinik'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');

    Route::get('/reservations', [ReservationQueueController::class, 'index'])->name('admin.reservations.index');
    Route::post('/queues/{queue}/transition', [ReservationQueueController::class, 'transitionQueue'])->name('admin.queues.transition');
    Route::post('/reservations/{reservation}/complete', [ReservationQueueController::class, 'completeReservation'])->name('admin.reservations.complete');
    Route::post('/reservations/{reservation}/cancel', [ReservationQueueController::class, 'cancelReservation'])->name('admin.reservations.cancel');

    Route::get('/orders', [OrderShipmentController::class, 'index'])->name('admin.orders.index');
    Route::patch('/orders/{order}/status', [OrderShipmentController::class, 'updateOrderStatus'])->name('admin.orders.status');
    Route::patch('/shipments/{shipment}/status', [OrderShipmentController::class, 'updateShipmentStatus'])->name('admin.shipments.status');

    Route::get('/payments', [PaymentController::class, 'index'])->name('admin.payments.index');
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('admin.payments.verify');
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('admin.payments.refund');

    // Khusus Admin sistem (Manajemen Treatment, Jadwal Praktik, Produk & Stok)
    Route::middleware('role:Admin')->group(function (): void {
        Route::get('/treatments', [AdminTreatmentController::class, 'index'])->name('admin.treatments.index');
        Route::post('/treatments', [AdminTreatmentController::class, 'store'])->name('admin.treatments.store');
        Route::patch('/treatments/{treatment}', [AdminTreatmentController::class, 'update'])->name('admin.treatments.update');
        Route::delete('/treatments/{treatment}', [AdminTreatmentController::class, 'destroy'])->name('admin.treatments.destroy');

        Route::get('/schedules', [ScheduleController::class, 'index'])->name('admin.schedules.index');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('admin.schedules.store');
        Route::patch('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('admin.schedules.update');

        Route::get('/products', [AdminProductController::class, 'index'])->name('admin.products.index');
        Route::post('/products', [AdminProductController::class, 'store'])->name('admin.products.store');
        Route::patch('/products/{product}', [AdminProductController::class, 'update'])->name('admin.products.update');
        Route::post('/inventories/{inventory}/restock', [AdminProductController::class, 'restock'])->name('admin.inventories.restock');
    });
});

// ============================================================
// DOKTER ROUTES
// ============================================================
Route::prefix('dokter')->middleware(['auth', 'role:Dokter'])->group(function (): void {
    Route::get('/jadwal', [DoctorController::class, 'schedule'])->name('dokter.jadwal');
    Route::get('/rekam-medis', [DoctorController::class, 'recordsIndex'])->name('dokter.rekam.index');
    Route::get('/rekam-medis/{reservation}', [DoctorController::class, 'showRecord'])->name('dokter.rekam.show');
    Route::post('/rekam-medis/{reservation}', [DoctorController::class, 'storeRecord'])->name('dokter.rekam.store');
});

// ============================================================
// TERAPIS ROUTES
// ============================================================
Route::prefix('terapis')->middleware(['auth', 'role:Terapis'])->group(function (): void {
    Route::get('/jadwal', [TherapistController::class, 'schedule'])->name('terapis.jadwal');
    Route::get('/catatan-tindakan', [TherapistController::class, 'recordsIndex'])->name('terapis.catatan.index');
    Route::get('/catatan-tindakan/{reservation}', [TherapistController::class, 'showRecord'])->name('terapis.catatan.show');
    Route::post('/catatan-tindakan/{reservation}', [TherapistController::class, 'storeRecord'])->name('terapis.catatan.store');
});
