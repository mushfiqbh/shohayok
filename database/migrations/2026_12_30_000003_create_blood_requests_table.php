<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('patient_name');
            $table->string('blood_group', 3)->index();
            $table->unsignedTinyInteger('units')->default(1);
            $table->string('division');
            $table->string('district')->index();
            $table->string('upazila')->nullable();
            $table->string('hospital');
            $table->string('contact_phone', 20);
            $table->date('needed_by');
            $table->string('urgency', 10)->default('normal')->index();
            $table->string('status', 20)->default('open')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_requests');
    }
};
