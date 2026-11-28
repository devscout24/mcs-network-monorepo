<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            $table->string('postcode', 20)->nullable()->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('customer_postcode', 20)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            $table->string('postcode', 15)->nullable()->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('customer_postcode', 15)->change();
        });
    }
};
