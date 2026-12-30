<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 32)->default('editor');
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('slug')->unique();
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('author');
            $table->string('category')->nullable()->index();
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedSmallInteger('pages')->nullable();
            $table->unsignedInteger('weight_g')->nullable();
            $table->unsignedInteger('price_west_sen')->nullable();
            $table->unsignedInteger('price_east_sen')->nullable();
            $table->integer('stock')->default(0);
            $table->integer('stock_reserved')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 20)->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamp('marketing_consent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone', 20);
            $table->string('delivery_method', 10);
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('postcode', 5)->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('region', 10);
            $table->unsignedInteger('subtotal_sen');
            $table->unsignedInteger('shipping_sen');
            $table->unsignedInteger('total_sen');
            $table->string('status', 32)->index();
            $table->string('stock_state', 10)->default('ditahan');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->string('courier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->text('staff_note')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->unsignedInteger('unit_price_sen');
            $table->unsignedInteger('quantity');
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->morphs('payable');
            $table->string('reference')->nullable()->index();
            $table->boolean('successful');
            $table->unsignedInteger('amount_sen')->nullable();
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('region', 10);
            $table->unsignedInteger('max_weight_g');
            $table->unsignedInteger('price_sen');
            $table->timestamps();
            $table->unique(['region', 'max_weight_g']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('subject');
            $table->string('action', 32);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'shipping_rates', 'payments', 'order_items', 'orders', 'contacts', 'books'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'role', 'app_authentication_secret', 'app_authentication_recovery_codes',
        ]));
    }
};
