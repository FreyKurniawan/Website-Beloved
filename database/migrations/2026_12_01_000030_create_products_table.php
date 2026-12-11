<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('drop_id')->nullable()->constrained('drops')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 40)->unique();
            $table->text('description')->nullable();
            $table->string('material')->nullable();
            $table->unsignedSmallInteger('gsm')->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('cost_price')->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->enum('status', ['draft', 'live', 'locked', 'archived'])->default('draft');
            $table->unsignedSmallInteger('edition_no')->nullable();
            $table->unsignedTinyInteger('max_per_account')->nullable();
            $table->timestamp('release_at')->nullable();
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
