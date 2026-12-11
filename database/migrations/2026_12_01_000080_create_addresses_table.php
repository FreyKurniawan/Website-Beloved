<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 30)->default('Rumah');
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->text('address_line');
            $table->string('city', 80);
            $table->string('postal_code', 10)->nullable();
            $table->string('courier_note', 120)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
