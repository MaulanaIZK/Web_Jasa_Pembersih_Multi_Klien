<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Data simulasi untuk demo: mitra (aktif/pending/ditangguhkan), pelanggan, pesanan 45 hari terakhir,
 * pembayaran, ledger, dan tiket bantuan. Semua akun berakhiran @demo.cleanership.test.
 *
 * Jalankan : php artisan db:seed --class=DemoDataSeeder
 * Hapus    : php artisan db:seed --class=DemoDataCleanupSeeder
 */
class DemoDataSeeder extends Seeder
{
    private const DOMAIN = 'demo.cleanership.test';

    private const COMMISSION_RATE = 0.10;

    public function run(): void
    {
        if (DB::table('users')->where('email', 'like', '%@'.self::DOMAIN)->exists()) {
            $this->command->warn('Data simulasi sudah ada. Jalankan DemoDataCleanupSeeder lebih dulu bila ingin membuat ulang.');

            return;
        }

        mt_srand(20261214); // hasil sama setiap kali dijalankan
        $this->call(AdminSeeder::class);
        $now = Carbon::now();

        DB::transaction(function () use ($now): void {
            $mitra = $this->buatMitra($now);
            $pelanggan = $this->buatPelanggan($now);
            $this->buatPesanan($mitra, $pelanggan, $now);
            $this->buatTiket($mitra, $pelanggan, $now);
        });

        $this->ringkasan();
    }

    /**
     * @return list<array{user_id:int, client_id:int, bank:string, services:list<array{id:int,name:string,price:int}>}>
     */
    private function buatMitra(Carbon $now): array
    {
        $daftar = [
            ['CleanPro Surabaya', 'Budi Hartono', 'Surabaya', 'active', 'BCA', [
                ['Pembersihan Rumah Standar', 'Rumah', 150000],
                ['Deep Cleaning & Disinfeksi', 'Rumah', 350000],
                ['Pembersihan Kantor Harian', 'Kantor', 500000],
            ]],
            ['Kilau Mobil Jember', 'Siti Rahma', 'Jember', 'active', 'BRI', [
                ['Cuci Mobil Detailing', 'Mobil', 120000],
                ['Poles Body Mobil', 'Mobil', 300000],
                ['Cuci Interior Mobil', 'Mobil', 180000],
            ]],
            ['Sehat Bersih Banyuwangi', 'Andi Wijaya', 'Banyuwangi', 'active', 'Mandiri', [
                ['Cuci AC Split (1-2 PK)', 'Lainnya', 90000],
                ['Pembersihan Gudang', 'Gudang', 750000],
                ['Cuci Sofa & Karpet Busa', 'Rumah', 200000],
            ]],
            ['Bersih Jaya Malang', 'Rina Kusuma', 'Malang', 'pending', 'BNI', []],
            ['Fresh Home Kediri', 'Dedi Pratama', 'Kediri', 'pending', 'BCA', []],
            ['Rapi Kantor Denpasar', 'Wayan Sutama', 'Denpasar', 'suspended', 'BSI', [
                ['Pembersihan Kantor Mingguan', 'Kantor', 450000],
            ]],
        ];

        $aktif = [];

        foreach ($daftar as $i => [$bisnis, $pemilik, $kota, $status, $bank, $layanan]) {
            $dibuat = $status === 'pending' ? $now->copy()->subDays($i - 2) : $now->copy()->subDays(60 + $i);

            $userId = DB::table('users')->insertGetId([
                'name' => $pemilik,
                'email' => 'mitra'.($i + 1).'@'.self::DOMAIN,
                'password' => Hash::make('Mitra12345'),
                'role' => 'client',
                'status' => $status,
                'email_verified_at' => $status === 'pending' ? null : $now,
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ]);

            $clientId = DB::table('clients')->insertGetId([
                'user_id' => $userId,
                'name' => $pemilik,
                'slug' => 'demo-'.Str::slug($bisnis),
                'phone' => '0812345678'.($i + 10),
                'business_name' => $bisnis,
                'bank_name' => $bank,
                'bank_account_number' => '70012345'.($i + 10),
                'bank_account_holder' => $pemilik,
                'description' => 'Akun simulasi untuk demo platform.',
                'service_area' => $kota,
                'status' => $status,
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ]);

            $services = [];
            foreach ($layanan as [$nama, $kategori, $harga]) {
                $serviceId = DB::table('services')->insertGetId([
                    'client_id' => $clientId,
                    'name' => $nama,
                    'category' => $kategori,
                    'description' => 'Layanan '.$nama.' oleh '.$bisnis.'.',
                    'base_price' => $harga,
                    'is_active' => true,
                    'created_at' => $dibuat,
                    'updated_at' => $dibuat,
                ]);
                $services[] = ['id' => $serviceId, 'name' => $nama, 'price' => $harga];
            }

            if ($status === 'active') {
                $aktif[] = ['user_id' => $userId, 'client_id' => $clientId, 'bank' => $bank, 'services' => $services];
            }
        }

        return $aktif;
    }

    /**
     * @return list<int> id user pelanggan
     */
    private function buatPelanggan(Carbon $now): array
    {
        $nama = ['Ayu Lestari', 'Bagus Prakoso', 'Citra Dewi', 'Dimas Anggara', 'Eka Putri', 'Fajar Nugroho'];
        $ids = [];

        foreach ($nama as $i => $n) {
            $id = DB::table('users')->insertGetId([
                'name' => $n,
                'email' => 'pelanggan'.($i + 1).'@'.self::DOMAIN,
                'password' => Hash::make('Pelanggan123'),
                'role' => 'customer',
                'status' => 'active',
                'email_verified_at' => $now,
                'created_at' => $now->copy()->subDays(50),
                'updated_at' => $now->copy()->subDays(50),
            ]);

            DB::table('customer_profiles')->insert([
                'user_id' => $id,
                'phone_number' => '0813000000'.($i + 1),
                'address' => 'Jl. Contoh No. '.($i + 1).', Banyuwangi',
                'gender' => $i % 2 === 0 ? 'P' : 'L',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $ids[] = $id;
        }

        return $ids;
    }

    /**
     * @param  list<array{user_id:int, client_id:int, bank:string, services:list<array{id:int,name:string,price:int}>}>  $mitra
     * @param  list<int>  $pelanggan
     */
    private function buatPesanan(array $mitra, array $pelanggan, Carbon $now): void
    {
        $jam = [8, 9, 9, 9, 10, 10, 10, 11, 11, 13, 14, 15, 15, 16, 16, 17, 19]; // jam 9-10 dan 15-16 paling ramai
        $bankAsal = ['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI'];
        $alamat = ['Jl. Raya Giri No. 12', 'Perum Griya Asri Blok C5', 'Jl. Gajah Mada No. 7', 'Jl. Ahmad Yani No. 101', 'Ruko Sentra Niaga B3'];

        for ($n = 0; $n < 48; $n++) {
            $m = $mitra[mt_rand(0, count($mitra) - 1)];
            $userId = $pelanggan[mt_rand(0, count($pelanggan) - 1)];

            // Lebih banyak pesanan di hari-hari terakhir.
            $hariLalu = (int) floor(45 * ((mt_rand() / mt_getrandmax()) ** 1.4));
            $dibuat = $now->copy()->subDays($hariLalu)->setTime($jam[mt_rand(0, count($jam) - 1)], mt_rand(0, 59));
            if ($dibuat->isFuture()) {
                $dibuat = $dibuat->subDay();
            }

            $roll = mt_rand(1, 100);
            $status = match (true) {
                $roll <= 55 => 'selesai',
                $roll <= 72 => 'dikonfirmasi',
                $roll <= 82 => 'menunggu_pembayaran',
                default => 'dibatalkan',
            };
            $statusMitra = $status === 'menunggu_pembayaran' ? 'menunggu_konfirmasi' : $status;

            // 1-2 layanan berbeda dari mitra tersebut.
            $layanan = $m['services'];
            shuffle($layanan);
            $dipilih = array_slice($layanan, 0, mt_rand(1, min(2, count($layanan))));
            $subtotal = 0;
            $items = [];
            foreach ($dipilih as $s) {
                $qty = mt_rand(1, 2);
                $items[] = [$s, $qty, $s['price'] * $qty];
                $subtotal += $s['price'] * $qty;
            }

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $userId,
                'tracking_token' => Str::random(40),
                'location_address' => $alamat[mt_rand(0, count($alamat) - 1)],
                'scheduled_at' => $dibuat->copy()->addDays(mt_rand(1, 5)),
                'status' => $status,
                'total_amount' => $subtotal,
                'tax_amount' => 0,
                'service_fee' => 0,
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ]);

            $clientOrderId = DB::table('client_orders')->insertGetId([
                'order_id' => $orderId,
                'client_id' => $m['client_id'],
                'status' => $statusMitra,
                'subtotal' => $subtotal,
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ]);

            foreach ($items as [$s, $qty, $sub]) {
                DB::table('order_items')->insert([
                    'client_order_id' => $clientOrderId,
                    'service_id' => $s['id'],
                    'service_name_snapshot' => $s['name'],
                    'base_price_snapshot' => $s['price'],
                    'quantity' => $qty,
                    'subtotal' => $sub,
                    'created_at' => $dibuat,
                    'updated_at' => $dibuat,
                ]);
            }

            $statusBayar = match ($status) {
                'selesai', 'dikonfirmasi' => 'terverifikasi',
                'menunggu_pembayaran' => 'menunggu_verifikasi',
                default => mt_rand(0, 1) === 0 ? 'kedaluwarsa' : 'ditolak',
            };

            DB::table('payments')->insert([
                'order_id' => $orderId,
                'payment_reference' => 'DEMO-'.strtoupper(Str::random(10)),
                'amount' => $subtotal,
                'bank_origin' => $bankAsal[mt_rand(0, count($bankAsal) - 1)],
                'bank_destination' => $m['bank'],
                'proof_url' => null,
                'status' => $statusBayar,
                'created_at' => $dibuat->copy()->addMinutes(20),
                'updated_at' => $dibuat->copy()->addHours(2),
            ]);

            if ($status === 'selesai') {
                $selesai = $dibuat->copy()->addDays(2);
                $komisi = (int) round($subtotal * self::COMMISSION_RATE);

                DB::table('ledger_entries')->insert([
                    [
                        'client_id' => $m['client_id'], 'order_id' => $orderId, 'type' => 'credit', 'amount' => $subtotal,
                        'description' => 'Penjualan pesanan #'.$orderId, 'reference_type' => 'client_order', 'reference_id' => $clientOrderId,
                        'created_at' => $selesai, 'updated_at' => $selesai,
                    ],
                    [
                        'client_id' => $m['client_id'], 'order_id' => $orderId, 'type' => 'debit', 'amount' => $komisi,
                        'description' => 'Komisi platform pesanan #'.$orderId, 'reference_type' => 'client_order', 'reference_id' => $clientOrderId,
                        'created_at' => $selesai, 'updated_at' => $selesai,
                    ],
                ]);
            }
        }
    }

    /**
     * @param  list<array{user_id:int, client_id:int, bank:string, services:list<array{id:int,name:string,price:int}>}>  $mitra
     * @param  list<int>  $pelanggan
     */
    private function buatTiket(array $mitra, array $pelanggan, Carbon $now): void
    {
        if (! Schema::hasTable('support_tickets') || ! Schema::hasTable('support_ticket_replies')
            || ! Schema::hasColumn('support_tickets', 'subject')) {
            $this->command->warn('Tabel tiket bantuan belum ada (jalankan php artisan migrate). Bagian tiket dilewati.');

            return;
        }

        $adminId = DB::table('users')->where('email', 'admin@pembersih.test')->value('id');
        $punyaTipe = Schema::hasColumn('support_tickets', 'type') && Schema::hasColumn('support_tickets', 'contact_name');

        // [user_id, peran, kategori, subjek, pesan, status, hari lalu, balasan [[staf?, isi], ...]]
        $tiket = [
            [$pelanggan[0], 'customer', 'pesanan', 'Pesanan belum dikonfirmasi mitra', 'Sudah dua hari pesanan saya belum dikonfirmasi. Mohon dibantu.', 'open', 1, []],
            [$pelanggan[1], 'customer', 'pembayaran', 'Bukti transfer tidak terbaca', 'Saya sudah transfer tetapi status masih menunggu verifikasi.', 'answered', 3, [
                [true, 'Terima kasih. Silakan unggah ulang bukti transfer dengan foto yang lebih jelas.'],
            ]],
            [$mitra[0]['user_id'], 'client', 'akun', 'Cara mengganti nomor rekening', 'Bagaimana cara mengganti nomor rekening tujuan pembayaran?', 'in_progress', 2, [
                [true, 'Kami sedang memeriksa prosedur verifikasi rekening baru dan akan segera mengabari Anda.'],
            ]],
            [$pelanggan[2], 'customer', 'teknis', 'Gambar katalog tidak muncul', 'Beberapa gambar di halaman katalog tidak tampil di ponsel saya.', 'closed', 6, [
                [true, 'Masalah sudah diperbaiki. Silakan muat ulang halaman.'],
            ]],
            [$mitra[1]['user_id'], 'client', 'pembayaran', 'Verifikasi pembayaran pelanggan', 'Pelanggan mengaku sudah transfer tetapi mutasi belum masuk.', 'open', 1, [
                [true, 'Mohon cek mutasi rekening 1x24 jam. Bila belum masuk, hubungi pelanggan untuk bukti.'],
                [false, 'Baik, saya tunggu sampai besok. Terima kasih.'],
            ]],
        ];

        foreach ($tiket as [$userId, $peran, $kategori, $subjek, $pesan, $status, $hariLalu, $balasan]) {
            $this->simpanTiket($userId, $peran, 'bantuan', $kategori, $subjek, $pesan, null, $status, $hariLalu, $balasan, $adminId, $now, $punyaTipe);
        }

        if ($punyaTipe) {
            $this->simpanTiket($pelanggan[3], 'customer', 'pengaduan', 'saran', 'Saran: tambahkan filter harga pada katalog layanan', 'Mohon tambahkan filter rentang harga agar lebih mudah memilih layanan.', 'Dimas Anggara', 'open', 2, [], $adminId, $now, true);
            $this->simpanTiket($mitra[2]['user_id'], 'client', 'pengaduan', 'kritik', 'Kritik: notifikasi pesanan baru terlambat', 'Notifikasi pesanan baru kadang masuk terlambat sehingga pesanan terlewat.', 'Andi Wijaya', 'answered', 4, [
                [true, 'Terima kasih atas masukannya, akan kami tinjau bersama tim teknis.'],
            ], $adminId, $now, true);
        }
    }

    /**
     * @param  list<array{0:bool,1:string}>  $balasan
     */
    private function simpanTiket(int $userId, string $peran, string $tipe, string $kategori, string $subjek, string $pesan, ?string $kontak, string $status, int $hariLalu, array $balasan, mixed $adminId, Carbon $now, bool $punyaTipe): void
    {
        $dibuat = $now->copy()->subDays($hariLalu);
        $terakhir = $balasan === [] ? null : $dibuat->copy()->addHours(3);

        $baris = [
            'user_id' => $userId,
            'requester_role' => $peran,
            'category' => $kategori,
            'subject' => $subjek,
            'message' => $pesan,
            'status' => $status,
            'last_reply_at' => $terakhir,
            'closed_at' => $status === 'closed' ? $terakhir : null,
            'created_at' => $dibuat,
            'updated_at' => $terakhir ?? $dibuat,
        ];

        if ($punyaTipe) {
            $baris['type'] = $tipe;
            $baris['contact_name'] = $kontak;
        }

        $tiketId = DB::table('support_tickets')->insertGetId($baris);

        foreach ($balasan as $k => [$staf, $isi]) {
            $waktu = $dibuat->copy()->addHours(3 + $k);
            DB::table('support_ticket_replies')->insert([
                'support_ticket_id' => $tiketId,
                'user_id' => $staf ? $adminId : $userId,
                'is_staff' => $staf,
                'body' => $isi,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }

    private function ringkasan(): void
    {
        $c = $this->command;
        $c->info('Data simulasi dibuat.');
        $c->table(['Data', 'Jumlah'], [
            ['Mitra (aktif / pending / ditangguhkan)', '3 / 2 / 1'],
            ['Pelanggan', '6'],
            ['Pesanan', (string) DB::table('orders')->count()],
            ['Pembayaran', (string) DB::table('payments')->count()],
            ['Entri ledger', (string) DB::table('ledger_entries')->count()],
            ['Tiket bantuan/pengaduan', Schema::hasTable('support_tickets') ? (string) DB::table('support_tickets')->count() : '-'],
        ]);
        $c->table(['Peran', 'Email', 'Password'], [
            ['Admin', 'admin@pembersih.test', 'password'],
            ['Mitra aktif', 'mitra1@'.self::DOMAIN.' (juga mitra2, mitra3)', 'Mitra12345'],
            ['Mitra pending', 'mitra4@'.self::DOMAIN.' (juga mitra5)', 'Mitra12345'],
            ['Pelanggan', 'pelanggan1@'.self::DOMAIN.' (sampai pelanggan6)', 'Pelanggan123'],
        ]);
    }
}