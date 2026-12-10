<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('proof_path');
            $table->foreignId('rejected_by')->nullable()->after('rejection_reason');
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            $table->timestamp('refunded_at')->nullable()->after('rejected_at');
            $table->foreignId('refunded_by')->nullable()->after('refunded_at');

            $table->foreign('rejected_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('refunded_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['rejected_by']);
            $table->dropForeign(['refunded_by']);
            $table->dropColumn(['rejection_reason', 'rejected_by', 'rejected_at', 'refunded_at', 'refunded_by']);
        });
    }
};
