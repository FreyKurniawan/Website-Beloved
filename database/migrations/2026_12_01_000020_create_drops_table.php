<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('batch_code', 40)->unique();
            $table->text('description')->nullable();
            $table->enum('status', ['upcoming', 'live', 'archived'])->default('upcoming');
            $table->timestamp('release_at')->nullable();
            $table->unsignedInteger('allocation_total')->default(0);
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('drops');
    }
};
