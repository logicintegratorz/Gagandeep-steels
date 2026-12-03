<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('trade_entries', function (Blueprint $table) {
            $table->boolean('has_loading')->default(false)->after('bhatti_rate');
            $table->boolean('has_freight')->default(false)->after('has_loading');
            $table->string('transporter', 150)->nullable()->after('has_freight');
            $table->decimal('party_rate', 14, 3)->nullable()->after('transporter');
        });
    }

    public function down(): void
    {
        Schema::table('trade_entries', function (Blueprint $table) {
            $table->dropColumn(['has_loading', 'has_freight', 'transporter', 'party_rate']);
        });
    }
};
