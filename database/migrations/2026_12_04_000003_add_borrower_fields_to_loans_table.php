<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('borrower_name')->nullable()->after('user_id');
            $table->string('division')->nullable()->after('borrower_name');
            $table->date('due_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['borrower_name', 'division']);
            $table->date('due_at')->nullable(false)->change();
        });
    }
};
