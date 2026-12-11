<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->enum('role', ['admin', 'customer'])->default('customer')->after('password');
            $table->unsignedTinyInteger('tier')->default(1)->after('role');
            $table->string('member_code', 20)->nullable()->unique()->after('tier');
            $table->string('city', 80)->nullable()->after('member_code');
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->string('favorite_size', 10)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
        });
    }
 
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'role', 'tier', 'member_code', 'city',
                'height_cm', 'weight_kg', 'favorite_size', 'terms_accepted_at',
            ]);
        });
    }
};
