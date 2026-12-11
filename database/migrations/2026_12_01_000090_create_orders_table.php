<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('recipient_name');
            $table->string('recipient_phone', 20);
            $table->text('shipping_address');
            $table->string('shipping_city', 80)->nullable();
            $table->string('courier_note', 120)->nullable();
            $table->string('shipping_courier', 40);
            $table->string('shipping_service', 40);
            $table->unsignedInteger('shipping_fee')->default(0);
            $table->unsignedInteger('insurance_fee')->default(0);
            $table->string('voucher_code', 30)->nullable();
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('total');
            $table->enum('payment_method', ['qris', 'va', 'cod']);
            $table->string('payment_channel', 20)->nullable();
            $table->enum('status', [
                'pending_payment', 'paid', 'qc', 'packed',
                'shipped', 'delivered', 'cancelled', 'returned',
            ])->default('pending_payment');
            $table->string('tracking_number', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
