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
        Schema::table('albaran_lineas', function (Blueprint $table) {
            $table->dropForeign(['albaran_id']);
            $table->foreign('albaran_id')->references('id')->on('albaranes')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('albaran_lineas', function (Blueprint $table) {
            $table->dropForeign(['albaran_id']);
            $table->foreign('albaran_id')->references('id')->on('albarans')->cascadeOnDelete();
        });
    }
};
