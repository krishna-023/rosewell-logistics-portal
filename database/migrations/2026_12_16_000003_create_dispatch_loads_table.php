<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dispatch_loads', function (Blueprint $table) {
            $table->id();
            $table->date('work_day')->index();
            $table->string('sequence')->nullable();
            $table->string('driver')->default('')->index();
            $table->string('company')->index();
            $table->string('load_number')->nullable()->index();
            $table->string('status')->default('Pending')->index();
            $table->string('pickup')->nullable();
            $table->string('delivery')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('remarks_amount', 12, 2)->default(0);
            $table->boolean('applied_for_payment')->default(false);
            $table->foreignId('quote_request_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['work_day', 'load_number', 'driver'], 'dispatch_load_identity_index');
        });
    }
    public function down(): void { Schema::dropIfExists('dispatch_loads'); }
};
