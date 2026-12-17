<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->string('invoice_status', 40)->default('Not invoiced')->index();
        });
    }

    public function down(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->dropIndex(['invoice_status']);
            $table->dropColumn('invoice_status');
        });
    }
};
