<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * SQL file already manages its own BEGIN/COMMIT block.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        $sql = file_get_contents(database_path('sql/lafia_database.sql'));
        DB::unprepared($sql);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS
                shipments,
                payments,
                order_items,
                orders,
                inventories,
                products,
                treatment_records,
                medical_records,
                queues,
                reservations,
                schedules,
                treatments,
                therapists,
                doctors,
                customers,
                users,
                roles
            CASCADE;

            DROP FUNCTION IF EXISTS fn_validate_user_profile() CASCADE;
            DROP FUNCTION IF EXISTS fn_validate_user_role_change() CASCADE;
        SQL);
    }
};
