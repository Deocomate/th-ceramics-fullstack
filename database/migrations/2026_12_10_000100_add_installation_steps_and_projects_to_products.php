<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('installation_steps')->nullable()->after('weight');
        });

        Schema::create('product_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('du_an_id')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'du_an_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_projects');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('installation_steps');
        });
    }
};
