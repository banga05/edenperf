<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factures des projets (rattachées à une demande, souvent issues d'un devis accepté) et
 * paiements reçus. Le numéro FAC-AAAA-0001 n'est attribué qu'à l'émission (numérotation
 * continue, sans trou : un brouillon supprimé ne consomme pas de numéro). Les coordonnées
 * du client sont recopiées sur la facture pour qu'elle reste intacte si la demande change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('estimate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number', 20)->nullable()->unique();
            $table->string('title', 190);
            $table->json('lines');
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->text('intro')->nullable();
            $table->text('terms')->nullable();
            $table->string('client_name', 120);
            $table->string('client_company', 160)->nullable();
            $table->string('client_phone', 40)->nullable();
            $table->string('client_email', 190)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('due_on')->nullable();
            $table->string('status', 12)->default('brouillon');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'due_on']);
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('paid_on');
            $table->string('method', 20);
            $table->string('note', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('paid_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
    }
};
