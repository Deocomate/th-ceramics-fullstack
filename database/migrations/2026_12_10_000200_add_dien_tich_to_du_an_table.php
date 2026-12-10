<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('du_an', function (Blueprint $table) {
            // Floor or roof area of the project in square metres.
            $table->decimal('dien_tich', 12, 2)->nullable()->after('nam');
        });
    }

    public function down(): void
    {
        Schema::table('du_an', function (Blueprint $table) {
            $table->dropColumn('dien_tich');
        });
    }
};
