<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus seluruh data simulasi (akun @demo.cleanership.test beserta turunannya).
 * Jalankan: php artisan db:seed --class=DemoDataCleanupSeeder
 * Hanya untuk lingkungan pengembangan: ledger demo ikut dihapus.
 */
class DemoDataCleanupSeeder extends Seeder
{
    public function run(): void
    {
        $userIds = DB::table('users')->where('email', 'like', '%@demo.cleanership.test')->pluck('id');

        if ($userIds->isEmpty()) {
            $this->command->info('Tidak ada data simulasi.');

            return;
        }

        DB::transaction(function () use ($userIds): void {
            $clientIds = DB::table('clients')->whereIn('user_id', $userIds)->pluck('id');
            $orderIds = DB::table('orders')->whereIn('user_id', $userIds)->pluck('id');

            DB::table('ledger_entries')
                ->where(fn ($q) => $q->whereIn('client_id', $clientIds)->orWhereIn('order_id', $orderIds))
                ->delete();
            DB::table('payments')->whereIn('order_id', $orderIds)->delete();
            DB::table('orders')->whereIn('id', $orderIds)->delete(); // client_orders & order_items ikut terhapus
            DB::table('services')->whereIn('client_id', $clientIds)->delete();

            if (Schema::hasTable('support_tickets')) {
                $tiketIds = DB::table('support_tickets')->whereIn('user_id', $userIds)->pluck('id');
                if (Schema::hasTable('support_ticket_replies')) {
                    DB::table('support_ticket_replies')->whereIn('support_ticket_id', $tiketIds)->delete();
                }
                DB::table('support_tickets')->whereIn('id', $tiketIds)->delete();
            }

            DB::table('clients')->whereIn('id', $clientIds)->delete();
            DB::table('users')->whereIn('id', $userIds)->delete();
        });

        $this->command->info('Data simulasi dihapus.');
    }
}