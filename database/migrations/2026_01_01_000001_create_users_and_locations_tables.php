<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->after('email')->index();
            $table->string('role', 32)->default('customer')->after('password')->index();
            $table->boolean('is_active')->default(true)->after('role');
            $table->unsignedInteger('bonus_points')->default(0)->after('is_active');
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('bonus_points');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->timestamp('last_login_at')->nullable()->after('locked_until');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('region')->nullable();
            $table->decimal('delivery_base_price', 12, 2)->default(0);
            $table->decimal('free_delivery_threshold', 12, 2)->nullable();
            $table->unsignedTinyInteger('delivery_days_min')->default(1);
            $table->unsignedTinyInteger('delivery_days_max')->default(3);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('delivery_price', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['city_id', 'name']);
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('label', 64)->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 32)->nullable();
            $table->string('street');
            $table->string('building', 64);
            $table->string('apartment', 64)->nullable();
            $table->string('entrance', 32)->nullable();
            $table->string('floor', 32)->nullable();
            $table->boolean('has_elevator')->default(false);
            $table->string('postal_code', 32)->nullable();
            $table->text('comment')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('cities');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropIndex(['role']);
            $table->dropColumn([
                'phone',
                'role',
                'is_active',
                'bonus_points',
                'failed_login_attempts',
                'locked_until',
                'last_login_at',
            ]);
        });
    }
};
