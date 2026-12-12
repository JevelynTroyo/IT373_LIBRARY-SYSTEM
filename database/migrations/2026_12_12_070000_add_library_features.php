<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn')->nullable()->unique();
            $table->string('publisher')->nullable();
            $table->text('description')->nullable();
            $table->string('digital_file')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('loan_limit')->default(5);
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('barcode')->unique();
            $table->string('status')->default('available')->index();
            $table->string('location')->nullable();
            $table->timestamps();
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('due_at')->index();
            $table->dateTime('returned_at')->nullable()->index();
            $table->unsignedSmallInteger('renewal_count')->default(0);
            $table->decimal('fine_amount', 8, 2)->default(0);
            $table->dateTime('fine_paid_at')->nullable();
            $table->dateTime('reminder_sent_at')->nullable();
            $table->dateTime('overdue_notice_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reserved_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
            $table->string('status')->default('pending')->index();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();
            $table->index(['book_id', 'status', 'created_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('auditable');
            $table->json('details')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('book_copies');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('loan_limit');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['isbn']);
            $table->dropColumn(['isbn', 'publisher', 'description', 'digital_file']);
        });
    }
};
