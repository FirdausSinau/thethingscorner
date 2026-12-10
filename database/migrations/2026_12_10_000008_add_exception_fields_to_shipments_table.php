<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->text('exception_reason')->nullable()->after('notes');
            $table->timestamp('lost_at')->nullable()->after('exception_reason');
            $table->timestamp('returned_at')->nullable()->after('lost_at');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['exception_reason', 'lost_at', 'returned_at']);
        });
    }
};
