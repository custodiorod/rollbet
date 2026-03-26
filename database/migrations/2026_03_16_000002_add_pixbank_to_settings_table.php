<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'pixbank_is_enable')) {
                $table->boolean('pixbank_is_enable')->default(false)->after('bspay_is_enable');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'pixbank_is_enable')) {
                $table->dropColumn('pixbank_is_enable');
            }
        });
    }
};
