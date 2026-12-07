<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('billing_email')->nullable()->after('personal');
            $table->string('billing_name')->nullable()->after('billing_email');
            $table->text('billing_address')->nullable()->after('billing_name');
            $table->string('tax_id', 64)->nullable()->after('billing_address');
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 64);
            $table->string('interval', 16);
            $table->string('status', 32)->index();
            $table->string('gateway', 32);
            $table->string('gateway_id')->nullable()->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable()->index();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number', 32)->unique();
            $table->string('status', 16)->index();
            $table->string('currency', 3);
            $table->unsignedBigInteger('subtotal');
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('tax');
            $table->unsignedBigInteger('total');
            $table->json('billing_details')->nullable();
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('gateway', 32);
            $table->string('gateway_id')->nullable()->index();
            $table->string('payment_reference')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscriptions');
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['billing_email', 'billing_name', 'billing_address', 'tax_id']);
        });
    }
};
