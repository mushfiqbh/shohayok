<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('blood_group', 3)->nullable()->after('phone');
            $table->string('division')->nullable()->after('blood_group');
            $table->string('district')->nullable()->index()->after('division');
            $table->string('upazila')->nullable()->after('district');
            $table->decimal('latitude', 10, 7)->nullable()->after('upazila');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('role', 20)->default(UserRole::User->value)->index()->after('longitude');
            $table->string('status', 20)->default(UserStatus::Active->value)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone',
                'blood_group',
                'division',
                'district',
                'upazila',
                'latitude',
                'longitude',
                'role',
                'status',
                'last_login_at',
            ]);
        });
    }
};
