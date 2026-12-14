<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->string('province_name', 100)->nullable()->after('full_address');
            $table->string('city_name', 100)->nullable()->after('province_name');
            $table->string('district_name', 100)->nullable()->after('city_name');
            $table->string('village_name', 100)->nullable()->after('district_name');
            $table->string('postal_code', 10)->nullable()->after('village_name');
            $table->string('landmark', 160)->nullable()->after('postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->dropColumn([
                'province_name', 'city_name', 'district_name',
                'village_name', 'postal_code', 'landmark',
            ]);
        });
    }
};
