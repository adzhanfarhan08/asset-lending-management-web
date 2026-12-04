<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->unsignedInteger('returned_quantity')->default(0)->after('quantity');
            $table->date('requested_due_at')->nullable()->after('due_at');
            $table->text('extension_reason')->nullable()->after('requested_due_at');
            $table->string('extension_status')->nullable()->after('extension_reason');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn([
                'returned_quantity',
                'requested_due_at',
                'extension_reason',
                'extension_status',
            ]);
        });
    }
};
