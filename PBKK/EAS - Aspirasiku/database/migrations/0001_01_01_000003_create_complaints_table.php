<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table): void {
            $table->id();
            $table->string('complaint_number', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('status_id')->constrained('statuses')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status_id', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('complaints'); }
};
