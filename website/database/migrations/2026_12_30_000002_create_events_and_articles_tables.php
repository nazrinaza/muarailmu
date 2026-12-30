<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type', 20);
            $table->text('description')->nullable();
            $table->string('speaker')->nullable();
            $table->string('poster_path')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->boolean('is_online')->default(false);
            $table->string('venue')->nullable();
            $table->string('address')->nullable();
            $table->string('online_url', 500)->nullable();
            $table->boolean('takes_registration')->default(true);
            $table->unsignedInteger('capacity')->nullable(); // kosong = tiada had
            $table->unsignedInteger('fee_sen')->default(0);
            $table->dateTime('registration_closes_at')->nullable(); // kosong = sehingga program bermula
            $table->ulid('series_id')->nullable()->index();
            $table->dateTime('published_at')->nullable()->index();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 20);
            $table->unsignedInteger('total_sen')->default(0);
            $table->string('status', 32);
            $table->dateTime('expires_at')->nullable()->index();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('attended_at')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->text('staff_note')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'status']);
        });

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('author');
            $table->string('category')->nullable()->index();
            $table->string('excerpt', 300)->nullable();
            $table->string('cover_path')->nullable();
            $table->json('body');
            $table->json('references')->nullable();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('draf');
            $table->string('review_note', 500)->nullable();
            $table->dateTime('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['articles', 'registrations', 'events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
