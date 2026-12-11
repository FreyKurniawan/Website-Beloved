<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('spec')->nullable();
            $table->unsignedInteger('demand_meters');
            $table->enum('priority', ['tinggi', 'sedang', 'naik'])->default('sedang');
            $table->string('priority_note', 20)->nullable();
            $table->unsignedSmallInteger('restock_days');
            $table->string('advice');
            $table->timestamp('ordered_at')->nullable();
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
