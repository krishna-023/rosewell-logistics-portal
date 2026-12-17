<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->string('invoice_number', 120)->nullable()->index();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->dropIndex(['invoice_number']);
            $table->dropColumn(['invoice_number', 'notes']);
        });
    }
};
