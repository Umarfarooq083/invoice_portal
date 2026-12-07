<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('apr_rules', function (Blueprint $table) {
            $table->dropUnique('apr_rules_block_id_unique');
        });

        DB::statement('CREATE UNIQUE INDEX apr_rules_block_id_unique ON apr_rules (block_id) WHERE deleted_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS apr_rules_block_id_unique');

        Schema::table('apr_rules', function (Blueprint $table) {
            $table->unique('block_id', 'apr_rules_block_id_unique');
        });
    }
};
