<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->json('photos')->nullable()->after('description');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->json('photos')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', fn(Blueprint $table) => $table->dropColumn('photos'));
        Schema::table('tenants', fn(Blueprint $table) => $table->dropColumn('photos'));
    }
};
