<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('engineers', 'covered_postcodes')) {
            Schema::table('engineers', function (Blueprint $table) {
                $table->json('covered_postcodes')->nullable()->after('postcode');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('engineers', 'covered_postcodes')) {
            Schema::table('engineers', function (Blueprint $table) {
                $table->dropColumn('covered_postcodes');
            });
        }
    }
};
