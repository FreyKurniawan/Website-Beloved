<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_trends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->unsignedInteger('volume');
            $table->timestamps();
 
            $table->unique(['material_id', 'month']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('material_trends');
    }
};
