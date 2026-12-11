<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('courier', 40);
            $table->string('service', 40);
            $table->string('eta_label', 40);
            $table->unsignedInteger('fee')->default(0);
            $table->boolean('is_free_eligible')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('shipping_services');
    }
};
