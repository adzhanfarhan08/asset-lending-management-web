<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('return_condition')->nullable()->after('returned_at');
            $table->text('return_notes')->nullable()->after('return_condition');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedInteger('damaged_quantity')->default(0)->after('available_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['return_condition', 'return_notes']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('damaged_quantity');
        });
    }
};
