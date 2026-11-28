<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanOperationalDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:clean-operational-data {--force : Force the operation without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove seed and test data from bookings, jobs lifecycle, engineers roster, and applications, preserving super admin and CMS content.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->warn('Removing operational seed/test data (bookings, jobs lifecycle, engineers roster, applications)...');

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        // 1. Jobs lifecycle & earnings
        if (Schema::hasTable('job_checklist_responses')) {
            DB::table('job_checklist_responses')->truncate();
        }
        if (Schema::hasTable('job_photos')) {
            DB::table('job_photos')->truncate();
        }
        if (Schema::hasTable('earnings')) {
            DB::table('earnings')->truncate();
        }
        if (Schema::hasTable('payout_requests')) {
            DB::table('payout_requests')->truncate();
        }
        if (Schema::hasTable('service_jobs')) {
            DB::table('service_jobs')->truncate();
        }
        if (Schema::hasTable('jobs')) {
            DB::table('jobs')->truncate();
        }

        // 2. Bookings, booking items, vehicles & reviews
        if (Schema::hasTable('reviews')) {
            DB::table('reviews')->truncate();
        }
        if (Schema::hasTable('booking_items')) {
            DB::table('booking_items')->truncate();
        }
        if (Schema::hasTable('vehicles')) {
            DB::table('vehicles')->truncate();
        }
        if (Schema::hasTable('bookings')) {
            DB::table('bookings')->truncate();
        }

        // 3. Engineers roster, schedules, payment methods
        if (Schema::hasTable('engineer_schedules')) {
            DB::table('engineer_schedules')->truncate();
        }
        if (Schema::hasTable('payment_methods')) {
            DB::table('payment_methods')->truncate();
        }
        if (Schema::hasTable('engineers')) {
            DB::table('engineers')->truncate();
        }

        // 4. Applications
        if (Schema::hasTable('engineer_applications')) {
            DB::table('engineer_applications')->truncate();
        }

        // 5. Remove engineer users, keep super admin accounts
        $engineerUserIds = User::where('role', '!=', 'super_admin')
            ->where('email', '!=', 'admin@mcsnetwork.co.uk')
            ->pluck('id');

        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $engineerUserIds)
                ->delete();
        }

        User::whereIn('id', $engineerUserIds)->delete();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->info('Operational seed data successfully removed!');
        $this->table(
            ['Entity', 'Remaining Records'],
            [
                ['Bookings', DB::table('bookings')->count()],
                ['Vehicles', DB::table('vehicles')->count()],
                ['Jobs (service_jobs)', Schema::hasTable('service_jobs') ? DB::table('service_jobs')->count() : 0],
                ['Engineers Roster', DB::table('engineers')->count()],
                ['Engineer Applications', DB::table('engineer_applications')->count()],
                ['Super Admin Accounts', User::where('role', 'super_admin')->count()],
            ]
        );

        return self::SUCCESS;
    }
}
