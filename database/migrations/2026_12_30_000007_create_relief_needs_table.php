<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relief_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->index();
            $table->string('title');
            $table->string('quantity');
            $table->string('division');
            $table->string('district')->index();
            $table->string('upazila')->nullable();
            $table->string('urgency', 10)->default('normal');
            $table->string('contact_phone', 20);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relief_needs');
    }
};
