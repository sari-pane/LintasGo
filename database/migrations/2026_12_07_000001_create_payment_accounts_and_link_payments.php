<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel rekening bank dan QRIS tujuan pembayaran (dikelola admin)
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['bank', 'qris']);
            $table->string('provider_name', 100);            // BCA, Mandiri, atau QRIS
            $table->string('account_number', 50);            // no. rekening (bank) / NMID (qris)
            $table->string('account_name', 150);             // atas nama (bank) / nama merchant (qris)
            $table->string('merchant_city', 50)->nullable(); // khusus qris
            $table->text('qris_payload')->nullable();        // khusus qris: string QRIS statis resmi (opsional)
            $table->text('instructions')->nullable();        // catatan tambahan untuk penumpang
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['type', 'provider_name', 'account_number'], 'uk_payment_account_identity');
            $table->index(['type', 'is_active'], 'idx_payment_account_type_active');
        });

        // 2. Catat rekening/QRIS tujuan yang dipakai pada setiap percobaan pembayaran
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_account_id')
                ->nullable()
                ->after('payment_method')
                ->constrained('payment_accounts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_account_id');
        });

        Schema::dropIfExists('payment_accounts');
    }
};