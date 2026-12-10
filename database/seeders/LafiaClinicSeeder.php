<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Inventory;
use App\Models\MedicalRecord;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Queue;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Shipment;
use App\Models\Therapist;
use App\Models\Treatment;
use App\Models\TreatmentRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LafiaClinicSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // 1. Seed Roles sesuai lafia_seed.sql
            $sqlSeed = file_get_contents(database_path('sql/lafia_seed.sql'));
            // Jalankan pernyataan INSERT peran tanpa BEGIN/COMMIT bertumpuk
            $roleNames = [
                Role::ADMIN,
                Role::PETUGAS_KLINIK,
                Role::PELANGGAN,
                Role::DOKTER,
                Role::TERAPIS,
            ];
            $roles = [];
            foreach ($roleNames as $roleName) {
                $roles[$roleName] = Role::firstOrCreate(['nama_role' => $roleName]);
            }

            if (User::query()->exists()) {
                return;
            }

            $demoPassword = Hash::make('password123');

            // 2. Seed Users & Role Profiles (data sintetis/simulasi)
            User::create([
                'id_role' => $roles[Role::ADMIN]->id_role,
                'nama' => 'Admin LAFIÀ',
                'email' => 'admin@lafia.id',
                'password' => $demoPassword,
                'no_telepon' => '0411 123 456',
            ]);

            User::create([
                'id_role' => $roles[Role::PETUGAS_KLINIK]->id_role,
                'nama' => 'Putri Handayani',
                'email' => 'petugas@lafia.id',
                'password' => $demoPassword,
                'no_telepon' => '0812 9999 0001',
            ]);

            $amaraUser = User::create([
                'id_role' => $roles[Role::DOKTER]->id_role,
                'nama' => 'dr. Amara Dewi',
                'email' => 'amara@lafia.id',
                'password' => $demoPassword,
                'no_telepon' => '0813 1111 2222',
            ]);
            $amara = Doctor::create([
                'user_id' => $amaraUser->id_user,
                'spesialisasi' => 'Aesthetic Medicine',
            ]);

            $bimaUser = User::create([
                'id_role' => $roles[Role::DOKTER]->id_role,
                'nama' => 'dr. Bima Pratama',
                'email' => 'bima@lafia.id',
                'password' => $demoPassword,
                'no_telepon' => '0813 3333 4444',
            ]);
            $bima = Doctor::create([
                'user_id' => $bimaUser->id_user,
                'spesialisasi' => 'Dermatology',
            ]);

            $sintaUser = User::create([
                'id_role' => $roles[Role::TERAPIS]->id_role,
                'nama' => 'Sinta Lestari',
                'email' => 'sinta@lafia.id',
                'password' => $demoPassword,
                'no_telepon' => '0857 5555 6666',
            ]);
            $sinta = Therapist::create([
                'user_id' => $sintaUser->id_user,
                'keahlian' => 'Facial Treatment, Body Spa',
            ]);

            $customersData = [
                'nadia' => ['Nadia Putri', 'nadia@email.com', '0812 3456 7890', 'Jl. Melati No. 8, Makassar', '2001-03-14'],
                'maya' => ['Maya Sari', 'maya@email.com', '0812 3456 7891', 'Jl. Mawar No. 14, Makassar', '1999-07-21'],
                'rina' => ['Rina Ayu', 'rina@email.com', '0812 3456 7892', 'Jl. Bougenville No. 5, Makassar', '2000-11-08'],
                'dewi' => ['Dewi Anggraini', 'dewi@email.com', '0812 3456 7893', 'Jl. Teratai No. 19, Makassar', '1998-05-12'],
                'lia' => ['Lia Kartika', 'lia@email.com', '0812 3456 7894', 'Jl. Kenanga No. 21, Makassar', '2002-01-25'],
            ];

            $customers = [];
            foreach ($customersData as $key => [$nama, $email, $phone, $alamat, $dob]) {
                $u = User::create([
                    'id_role' => $roles[Role::PELANGGAN]->id_role,
                    'nama' => $nama,
                    'email' => $email,
                    'password' => $demoPassword,
                    'no_telepon' => $phone,
                ]);
                $customers[$key] = Customer::create([
                    'user_id' => $u->id_user,
                    'alamat' => $alamat,
                    'tanggal_lahir' => $dob,
                ]);
            }

            // 3. Seed Treatments
            $treatments = [
                'facial' => Treatment::create([
                    'nama_treatment' => 'Facial Glow',
                    'deskripsi' => 'Membersihkan dan mencerahkan wajah.',
                    'harga' => 250000,
                ]),
                'peeling' => Treatment::create([
                    'nama_treatment' => 'Chemical Peeling',
                    'deskripsi' => 'Eksfoliasi untuk tekstur dan noda bekas.',
                    'harga' => 450000,
                ]),
                'laser' => Treatment::create([
                    'nama_treatment' => 'Laser Rejuvenation',
                    'deskripsi' => 'Peremajaan kulit dengan laser.',
                    'harga' => 900000,
                ]),
                'acne' => Treatment::create([
                    'nama_treatment' => 'Acne Treatment',
                    'deskripsi' => 'Perawatan kulit berjerawat.',
                    'harga' => 350000,
                ]),
                'micro' => Treatment::create([
                    'nama_treatment' => 'Microneedling',
                    'deskripsi' => 'Merangsang pembentukan kolagen.',
                    'harga' => 750000,
                ]),
                'spa' => Treatment::create([
                    'nama_treatment' => 'Body Spa',
                    'deskripsi' => 'Relaksasi dan perawatan tubuh.',
                    'harga' => 300000,
                ]),
            ];

            // 4. Seed Products & Inventories
            $productsCatalog = [
                'wash' => ['Gentle Facial Wash', 'Pembersih wajah lembut harian.', 85000, 42, 10],
                'serum' => ['Brightening Serum', 'Niacinamide untuk mencerahkan.', 175000, 18, 5],
                'sunscreen' => ['Daily Sunscreen SPF 50', 'Perlindungan UV, dipakai pagi hari.', 120000, 3, 5],
                'night' => ['Night Repair Cream', 'Melembapkan saat tidur.', 165000, 25, 5],
                'toner' => ['Hydrating Toner', 'Menyegarkan dan menghidrasi.', 95000, 31, 5],
                'spot' => ['Acne Spot Gel', 'Gel totol untuk jerawat.', 70000, 0, 5],
            ];

            $products = [];
            foreach ($productsCatalog as $key => [$name, $desc, $price, $stock, $minStock]) {
                $product = Product::create([
                    'nama_produk' => $name,
                    'deskripsi' => $desc,
                    'harga' => $price,
                ]);
                Inventory::create([
                    'id_product' => $product->id_product,
                    'jumlah_stok' => $stock,
                    'stok_minimum' => $minStock,
                ]);
                $products[$key] = $product;
            }

            // 5. Seed Schedules, Reservations, Queues, Medical & Treatment Records
            $today = Carbon::today();
            $dayPlus1 = $today->copy()->addDay();
            $dayPlus2 = $today->copy()->addDays(2);
            $dayPlus3 = $today->copy()->addDays(3);
            $dayMinus14 = $today->copy()->subDays(14);
            $dayMinus28 = $today->copy()->subDays(28);
            $dayMinus45 = $today->copy()->subDays(45);

            // Riwayat lampau untuk Rina Ayu (rekam medis sebelumnya) & Dewi Anggraini (catatan tindakan sebelumnya) & Nadia
            $pastSchRina1 = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayMinus45->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $pastResRina1 = Reservation::create([
                'id_customer' => $customers['rina']->id_customer,
                'id_treatment' => $treatments['acne']->id_treatment,
                'id_schedule' => $pastSchRina1->id_schedule,
                'tanggal_reservasi' => $dayMinus45->copy()->setTime(8, 30),
                'status' => Reservation::STATUS_SELESAI,
                'total_biaya' => $treatments['acne']->harga,
            ]);
            MedicalRecord::create([
                'id_reservation' => $pastResRina1->id_reservation,
                'tanggal_pemeriksaan' => $dayMinus45->copy()->setTime(9, 10),
                'keluhan' => 'Kulit cenderung berminyak dengan komedo terbuka di area T-zone.',
                'diagnosis' => 'Konsultasi awal — seborrhea ringan.',
                'catatan' => 'Kulit cenderung berminyak.',
            ]);

            $pastSchRina2 = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayMinus28->toDateString(),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $pastResRina2 = Reservation::create([
                'id_customer' => $customers['rina']->id_customer,
                'id_treatment' => $treatments['acne']->id_treatment,
                'id_schedule' => $pastSchRina2->id_schedule,
                'tanggal_reservasi' => $dayMinus28->copy()->setTime(9, 15),
                'status' => Reservation::STATUS_SELESAI,
                'total_biaya' => $treatments['acne']->harga,
            ]);
            MedicalRecord::create([
                'id_reservation' => $pastResRina2->id_reservation,
                'tanggal_pemeriksaan' => $dayMinus28->copy()->setTime(10, 5),
                'keluhan' => 'Muncul papul ringan pada area pipi kanan.',
                'diagnosis' => 'Acne vulgaris ringan.',
                'catatan' => 'Pakai pembersih lembut.',
            ]);

            $pastSchDewi = Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayMinus28->toDateString(),
                'jam_mulai' => '11:00:00',
                'jam_selesai' => '12:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $pastResDewi = Reservation::create([
                'id_customer' => $customers['dewi']->id_customer,
                'id_treatment' => $treatments['facial']->id_treatment,
                'id_schedule' => $pastSchDewi->id_schedule,
                'tanggal_reservasi' => $dayMinus28->copy()->setTime(10, 0),
                'status' => Reservation::STATUS_SELESAI,
                'total_biaya' => $treatments['facial']->harga,
            ]);
            TreatmentRecord::create([
                'id_reservation' => $pastResDewi->id_reservation,
                'tanggal_treatment' => $dayMinus28->copy()->setTime(11, 10),
                'catatan' => 'Facial Glow berjalan nyaman. Tidak ada reaksi iritasi.',
            ]);

            // Riwayat reservasi Nadia (selesai & dibatalkan)
            $pastSchNadiaDone = Schedule::create([
                'id_doctor' => $bima->id_doctor,
                'tanggal' => $dayMinus14->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $pastResNadiaDone = Reservation::create([
                'id_customer' => $customers['nadia']->id_customer,
                'id_treatment' => $treatments['acne']->id_treatment,
                'id_schedule' => $pastSchNadiaDone->id_schedule,
                'tanggal_reservasi' => $dayMinus14->copy()->subDay()->setTime(14, 0),
                'status' => Reservation::STATUS_SELESAI,
                'total_biaya' => $treatments['acne']->harga,
            ]);
            Payment::create([
                'id_reservation' => $pastResNadiaDone->id_reservation,
                'jumlah_bayar' => $treatments['acne']->harga,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $pastSchNadiaCancel = Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayMinus28->toDateString(),
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            $pastResNadiaCancel = Reservation::create([
                'id_customer' => $customers['nadia']->id_customer,
                'id_treatment' => $treatments['spa']->id_treatment,
                'id_schedule' => $pastSchNadiaCancel->id_schedule,
                'tanggal_reservasi' => $dayMinus28->copy()->subDays(2),
                'status' => Reservation::STATUS_DIBATALKAN,
                'total_biaya' => $treatments['spa']->harga,
            ]);
            Payment::create([
                'id_reservation' => $pastResNadiaCancel->id_reservation,
                'jumlah_bayar' => $treatments['spa']->harga,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_GAGAL,
            ]);

            // Antrean HARI INI (4 antrean sesuai 12-Admin-Dashboard.svg & 16-Admin-Reservasi.svg)
            $todaySch1 = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $today->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $todayRes1 = Reservation::create([
                'id_customer' => $customers['maya']->id_customer,
                'id_treatment' => $treatments['laser']->id_treatment,
                'id_schedule' => $todaySch1->id_schedule,
                'tanggal_reservasi' => $today->copy()->subDays(2),
                'status' => Reservation::STATUS_SELESAI,
                'total_biaya' => $treatments['laser']->harga,
            ]);
            Queue::create([
                'id_reservation' => $todayRes1->id_reservation,
                'nomor_antrean' => 'A-001',
                'status_antrean' => Queue::STATUS_SELESAI,
            ]);
            Payment::create([
                'id_reservation' => $todayRes1->id_reservation,
                'jumlah_bayar' => $treatments['laser']->harga,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);
            MedicalRecord::create([
                'id_reservation' => $todayRes1->id_reservation,
                'tanggal_pemeriksaan' => $today->copy()->setTime(9, 10),
                'keluhan' => 'Hiperpigmentasi ringan dan pori tampak besar.',
                'diagnosis' => 'Melasma epidermal ringan.',
                'catatan' => 'Sesi laser berjalan baik. Wajib gunakan sunscreen SPF 50 setiap pagi.',
            ]);

            $todaySch2 = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $today->toDateString(),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $todayRes2 = Reservation::create([
                'id_customer' => $customers['rina']->id_customer,
                'id_treatment' => $treatments['acne']->id_treatment,
                'id_schedule' => $todaySch2->id_schedule,
                'tanggal_reservasi' => $today->copy()->subDay(),
                'status' => Reservation::STATUS_TERKONFIRMASI,
                'total_biaya' => $treatments['acne']->harga,
            ]);
            Queue::create([
                'id_reservation' => $todayRes2->id_reservation,
                'nomor_antrean' => 'A-002',
                'status_antrean' => Queue::STATUS_DILAYANI,
            ]);
            Payment::create([
                'id_reservation' => $todayRes2->id_reservation,
                'jumlah_bayar' => $treatments['acne']->harga,
                'metode_pembayaran' => Payment::METODE_TUNAI,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $todaySch3 = Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $today->toDateString(),
                'jam_mulai' => '11:00:00',
                'jam_selesai' => '12:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $todayRes3 = Reservation::create([
                'id_customer' => $customers['dewi']->id_customer,
                'id_treatment' => $treatments['facial']->id_treatment,
                'id_schedule' => $todaySch3->id_schedule,
                'tanggal_reservasi' => $today->copy()->subDay(),
                'status' => Reservation::STATUS_TERKONFIRMASI,
                'total_biaya' => $treatments['facial']->harga,
            ]);
            Queue::create([
                'id_reservation' => $todayRes3->id_reservation,
                'nomor_antrean' => 'A-003',
                'status_antrean' => Queue::STATUS_DIPANGGIL,
            ]);
            Payment::create([
                'id_reservation' => $todayRes3->id_reservation,
                'jumlah_bayar' => $treatments['facial']->harga,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $todaySch4 = Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $today->toDateString(),
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $todayRes4 = Reservation::create([
                'id_customer' => $customers['lia']->id_customer,
                'id_treatment' => $treatments['spa']->id_treatment,
                'id_schedule' => $todaySch4->id_schedule,
                'tanggal_reservasi' => $today->copy()->setTime(8, 0),
                'status' => Reservation::STATUS_TERKONFIRMASI,
                'total_biaya' => $treatments['spa']->harga,
            ]);
            Queue::create([
                'id_reservation' => $todayRes4->id_reservation,
                'nomor_antrean' => 'A-004',
                'status_antrean' => Queue::STATUS_MENUNGGU,
            ]);
            Payment::create([
                'id_reservation' => $todayRes4->id_reservation,
                'jumlah_bayar' => $treatments['spa']->harga,
                'metode_pembayaran' => Payment::METODE_TRANSFER,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            // Slot tersedia hari ini & besok (+1, +2, +3) agar pelanggan bisa langsung reservasi
            Schedule::create([
                'id_doctor' => $bima->id_doctor,
                'tanggal' => $today->toDateString(),
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayPlus1->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_doctor' => $bima->id_doctor,
                'tanggal' => $dayPlus1->toDateString(),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayPlus1->toDateString(),
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);

            // Hari +2: slot penuh (reservasi Nadia) + slot tersedia untuk Dokter & Terapis
            $schPlus2Penuh1 = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayPlus2->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $resMayaPlus2 = Reservation::create([
                'id_customer' => $customers['maya']->id_customer,
                'id_treatment' => $treatments['laser']->id_treatment,
                'id_schedule' => $schPlus2Penuh1->id_schedule,
                'tanggal_reservasi' => now(),
                'status' => Reservation::STATUS_TERKONFIRMASI,
                'total_biaya' => $treatments['laser']->harga,
            ]);
            Queue::create([
                'id_reservation' => $resMayaPlus2->id_reservation,
                'nomor_antrean' => 'A-001',
                'status_antrean' => Queue::STATUS_MENUNGGU,
            ]);
            Payment::create([
                'id_reservation' => $resMayaPlus2->id_reservation,
                'jumlah_bayar' => $treatments['laser']->harga,
                'metode_pembayaran' => Payment::METODE_KARTU_DEBIT,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $schPlus2Nadia = Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayPlus2->toDateString(),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            $resNadiaPlus2 = Reservation::create([
                'id_customer' => $customers['nadia']->id_customer,
                'id_treatment' => $treatments['peeling']->id_treatment,
                'id_schedule' => $schPlus2Nadia->id_schedule,
                'tanggal_reservasi' => now(),
                'status' => Reservation::STATUS_TERKONFIRMASI,
                'total_biaya' => $treatments['peeling']->harga,
            ]);
            Queue::create([
                'id_reservation' => $resNadiaPlus2->id_reservation,
                'nomor_antrean' => 'A-002',
                'status_antrean' => Queue::STATUS_MENUNGGU,
            ]);
            Payment::create([
                'id_reservation' => $resNadiaPlus2->id_reservation,
                'jumlah_bayar' => $treatments['peeling']->harga,
                'metode_pembayaran' => Payment::METODE_TRANSFER,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            Schedule::create([
                'id_doctor' => $bima->id_doctor,
                'tanggal' => $dayPlus2->toDateString(),
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayPlus2->toDateString(),
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayPlus2->toDateString(),
                'jam_mulai' => '15:00:00',
                'jam_selesai' => '16:00:00',
                'status' => Schedule::STATUS_TIDAK_AKTIF,
            ]);

            // Hari +3: reservasi menunggu pembayaran Nadia + slot tersedia
            $schPlus3NadiaPending = Schedule::create([
                'id_therapist' => $sinta->id_therapist,
                'tanggal' => $dayPlus3->toDateString(),
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
                'status' => Schedule::STATUS_PENUH,
            ]);
            Reservation::create([
                'id_customer' => $customers['nadia']->id_customer,
                'id_treatment' => $treatments['facial']->id_treatment,
                'id_schedule' => $schPlus3NadiaPending->id_schedule,
                'tanggal_reservasi' => now(),
                'status' => Reservation::STATUS_MENUNGGU_PEMBAYARAN,
                'total_biaya' => $treatments['facial']->harga,
            ]);
            Schedule::create([
                'id_doctor' => $amara->id_doctor,
                'tanggal' => $dayPlus3->toDateString(),
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);
            Schedule::create([
                'id_doctor' => $bima->id_doctor,
                'tanggal' => $dayPlus3->toDateString(),
                'jam_mulai' => '11:00:00',
                'jam_selesai' => '12:00:00',
                'status' => Schedule::STATUS_TERSEDIA,
            ]);

            // 6. Seed Orders, Order Items, Shipments & Payments (sesuai 10-Customer-Pesanan.svg & 18-Admin-Pesanan-Pengiriman.svg)
            $orderNadiaActive = Order::create([
                'id_customer' => $customers['nadia']->id_customer,
                'tanggal_order' => now()->subHours(3),
                'total_harga' => 415000,
                'status_order' => Order::STATUS_DIKIRIM,
                'metode_penerimaan' => Order::METODE_DIKIRIM,
            ]);
            OrderItem::create([
                'id_order' => $orderNadiaActive->id_order,
                'id_product' => $products['serum']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 175000,
                'subtotal' => 175000,
            ]);
            OrderItem::create([
                'id_order' => $orderNadiaActive->id_order,
                'id_product' => $products['sunscreen']->id_product,
                'jumlah' => 2,
                'harga_satuan' => 120000,
                'subtotal' => 240000,
            ]);
            Payment::create([
                'id_order' => $orderNadiaActive->id_order,
                'jumlah_bayar' => 415000,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);
            Shipment::create([
                'id_order' => $orderNadiaActive->id_order,
                'alamat_pengiriman' => 'Jl. Melati No. 8, Makassar',
                'status_pengiriman' => Shipment::STATUS_DALAM_PENGIRIMAN,
            ]);

            $orderMayaPickup = Order::create([
                'id_customer' => $customers['maya']->id_customer,
                'tanggal_order' => now()->subHours(2),
                'total_harga' => 175000,
                'status_order' => Order::STATUS_DIPROSES,
                'metode_penerimaan' => Order::METODE_AMBIL_DI_KLINIK,
            ]);
            OrderItem::create([
                'id_order' => $orderMayaPickup->id_order,
                'id_product' => $products['serum']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 175000,
                'subtotal' => 175000,
            ]);
            Payment::create([
                'id_order' => $orderMayaPickup->id_order,
                'jumlah_bayar' => 175000,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $orderLiaShipping = Order::create([
                'id_customer' => $customers['lia']->id_customer,
                'tanggal_order' => now()->subDay(),
                'total_harga' => 165000,
                'status_order' => Order::STATUS_DIPROSES,
                'metode_penerimaan' => Order::METODE_DIKIRIM,
            ]);
            OrderItem::create([
                'id_order' => $orderLiaShipping->id_order,
                'id_product' => $products['night']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 165000,
                'subtotal' => 165000,
            ]);
            Payment::create([
                'id_order' => $orderLiaShipping->id_order,
                'jumlah_bayar' => 165000,
                'metode_pembayaran' => Payment::METODE_TRANSFER,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);
            Shipment::create([
                'id_order' => $orderLiaShipping->id_order,
                'alamat_pengiriman' => 'Jl. Kenanga No. 21, Makassar',
                'status_pengiriman' => Shipment::STATUS_MENUNGGU_PENGIRIMAN,
            ]);

            $orderRinaPickupReady = Order::create([
                'id_customer' => $customers['rina']->id_customer,
                'tanggal_order' => now()->subDay(),
                'total_harga' => 85000,
                'status_order' => Order::STATUS_SIAP_DIAMBIL,
                'metode_penerimaan' => Order::METODE_AMBIL_DI_KLINIK,
            ]);
            OrderItem::create([
                'id_order' => $orderRinaPickupReady->id_order,
                'id_product' => $products['wash']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 85000,
                'subtotal' => 85000,
            ]);
            Payment::create([
                'id_order' => $orderRinaPickupReady->id_order,
                'jumlah_bayar' => 85000,
                'metode_pembayaran' => Payment::METODE_TUNAI,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $orderDewiWaiting = Order::create([
                'id_customer' => $customers['dewi']->id_customer,
                'tanggal_order' => now()->subDay(),
                'total_harga' => 95000,
                'status_order' => Order::STATUS_MENUNGGU_PEMBAYARAN,
                'metode_penerimaan' => Order::METODE_DIKIRIM,
            ]);
            OrderItem::create([
                'id_order' => $orderDewiWaiting->id_order,
                'id_product' => $products['toner']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 95000,
                'subtotal' => 95000,
            ]);
            Payment::create([
                'id_order' => $orderDewiWaiting->id_order,
                'jumlah_bayar' => 95000,
                'metode_pembayaran' => Payment::METODE_TRANSFER,
                'status_pembayaran' => Payment::STATUS_MENUNGGU,
            ]);
            Shipment::create([
                'id_order' => $orderDewiWaiting->id_order,
                'alamat_pengiriman' => 'Jl. Teratai No. 19, Makassar',
                'status_pengiriman' => Shipment::STATUS_MENUNGGU_PENGIRIMAN,
            ]);

            // Riwayat selesai & refund untuk Nadia
            $orderNadiaDone = Order::create([
                'id_customer' => $customers['nadia']->id_customer,
                'tanggal_order' => $dayMinus14->copy()->setTime(11, 0),
                'total_harga' => 95000,
                'status_order' => Order::STATUS_SELESAI,
                'metode_penerimaan' => Order::METODE_AMBIL_DI_KLINIK,
            ]);
            OrderItem::create([
                'id_order' => $orderNadiaDone->id_order,
                'id_product' => $products['toner']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 95000,
                'subtotal' => 95000,
            ]);
            Payment::create([
                'id_order' => $orderNadiaDone->id_order,
                'jumlah_bayar' => 95000,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'status_pembayaran' => Payment::STATUS_LUNAS,
            ]);

            $orderNadiaRefund = Order::create([
                'id_customer' => $customers['nadia']->id_customer,
                'tanggal_order' => $dayMinus28->copy()->setTime(15, 0),
                'total_harga' => 165000,
                'status_order' => Order::STATUS_DIBATALKAN,
                'metode_penerimaan' => Order::METODE_DIKIRIM,
            ]);
            OrderItem::create([
                'id_order' => $orderNadiaRefund->id_order,
                'id_product' => $products['night']->id_product,
                'jumlah' => 1,
                'harga_satuan' => 165000,
                'subtotal' => 165000,
            ]);
            Payment::create([
                'id_order' => $orderNadiaRefund->id_order,
                'jumlah_bayar' => 165000,
                'metode_pembayaran' => Payment::METODE_KARTU_DEBIT,
                'status_pembayaran' => Payment::STATUS_REFUND,
            ]);
        });
    }
}
