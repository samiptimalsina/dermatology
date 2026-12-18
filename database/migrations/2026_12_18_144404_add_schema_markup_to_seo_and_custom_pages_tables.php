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
        Schema::table('seo_and_custom_pages_tables', function (Blueprint $table) {
            Schema::table('seo_meta', function (Blueprint $table) {
                $table->longText('schema_markup')->nullable();
            });

            Schema::table('custom_pages', function (Blueprint $table) {
                $table->longText('schema_markup')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seo_and_custom_pages_tables', function (Blueprint $table) {
            Schema::table('seo_meta', function (Blueprint $table) {
                $table->dropColumn('schema_markup');
            });

            Schema::table('custom_pages', function (Blueprint $table) {
                $table->dropColumn('schema_markup');
            });
        });
    }
};
