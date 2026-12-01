<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('bank_bin', 10)->nullable()->after('description');
            $table->string('bank_account_number', 30)->nullable()->after('bank_bin');
            $table->string('bank_account_name', 100)->nullable()->after('bank_account_number');
            $table->string('contact_phone', 20)->nullable()->after('bank_account_name');
            $table->text('invoice_note')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn([
                'bank_bin',
                'bank_account_number',
                'bank_account_name',
                'contact_phone',
                'invoice_note',
            ]);
        });
    }
};
