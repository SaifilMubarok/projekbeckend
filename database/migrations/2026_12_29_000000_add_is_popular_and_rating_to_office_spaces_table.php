<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('office_spaces', 'is_popular')) {
            Schema::table('office_spaces', function (Blueprint $table) {
                $table->boolean('is_popular')->default(false);
            });
        }

        if (! Schema::hasColumn('office_spaces', 'rating')) {
            // An inline CHECK also enforces the scale on SQLite, which ignores DECIMAL precision.
            $table = DB::connection()->getQueryGrammar()->wrapTable('office_spaces');
            DB::statement("ALTER TABLE {$table} ADD rating DECIMAL(2, 1) NULL
                CHECK (rating BETWEEN 0 AND 5 AND rating = ROUND(rating, 1))");
        }
    }

    public function down(): void
    {
        foreach (['rating', 'is_popular'] as $column) {
            Schema::whenTableHasColumn('office_spaces', $column, function (Blueprint $table) use ($column) {
                $table->dropColumn($column);
            });
        }
    }
};
