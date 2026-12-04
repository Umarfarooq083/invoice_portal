<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('block_merger_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->string('file_type')->nullable();
            $table->string('file_type_label')->nullable();
            $table->string('merging_type')->nullable();
            $table->string('merging_type_label')->nullable();
            $table->boolean('uses_balance_mode')->default(false);
            $table->boolean('show_builder_fields')->default(false);
            $table->boolean('use_plot_title_fields')->default(false);
            $table->json('balance_config')->nullable();
            $table->json('max_files_config')->nullable();
            $table->json('fee_config')->nullable();
            $table->json('size_validation_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['block_id', 'file_type', 'merging_type'], 'bmr_block_types_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_merger_rules');
    }
};
