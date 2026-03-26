<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateways', function (Blueprint $table) {
            if (! Schema::hasColumn('gateways', 'pixbank_uri')) {
                $table->string('pixbank_uri')->nullable()->after('bspay_cliente_secret');
            }
            if (! Schema::hasColumn('gateways', 'pixbank_client')) {
                $table->string('pixbank_client')->nullable()->after('pixbank_uri');
            }
            if (! Schema::hasColumn('gateways', 'pixbank_secret')) {
                $table->string('pixbank_secret')->nullable()->after('pixbank_client');
            }
            if (! Schema::hasColumn('gateways', 'pixbank_withdraw_key')) {
                $table->string('pixbank_withdraw_key')->nullable()->after('pixbank_secret');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gateways', function (Blueprint $table) {
            $columns = [];
            foreach (['pixbank_uri', 'pixbank_client', 'pixbank_secret', 'pixbank_withdraw_key'] as $column) {
                if (Schema::hasColumn('gateways', $column)) {
                    $columns[] = $column;
                }
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
