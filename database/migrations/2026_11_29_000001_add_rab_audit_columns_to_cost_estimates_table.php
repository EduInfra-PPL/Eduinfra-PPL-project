<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cost_estimates')) {
            return;
        }

        Schema::table('cost_estimates', function (Blueprint $table) {
            if (! Schema::hasColumn('cost_estimates', 'index_multiplier')) {
                $table->decimal('index_multiplier', 5, 2)->default(1.00)->after('unit_price');
            }
            if (! Schema::hasColumn('cost_estimates', 'revision_note')) {
                $table->string('revision_note', 255)->nullable()->after('approval_status');
            }
            if (! Schema::hasColumn('cost_estimates', 'approved_by')) {
                $table->string('approved_by', 150)->nullable()->after('revision_note');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('cost_estimates')) {
            return;
        }

        Schema::table('cost_estimates', function (Blueprint $table) {
            $dropCols = array_filter(
                ['index_multiplier', 'revision_note', 'approved_by'],
                fn (string $col) => Schema::hasColumn('cost_estimates', $col)
            );

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
