<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('name')->nullable()->change(); // pelanggan buletin hanya memberi emel
            $table->timestamp('unsubscribed_at')->nullable();
        });

        Schema::create('newsletters', function (Blueprint $table): void {
            $table->id();
            $table->string('subject', 150);
            $table->string('preheader', 150)->nullable();
            $table->longText('body');
            $table->string('status', 20)->default('draf')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('paused_until')->nullable();
            $table->timestamps();
        });

        // Satu baris bagi setiap penerima. Kunci unik menghalang emel berganda.
        Schema::create('newsletter_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('attempted_at')->nullable()->index();
            $table->string('error')->nullable();
            $table->unique(['newsletter_id', 'contact_id']);
            $table->index(['newsletter_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletters');
        // `name` kekal nullable: baris tanpa nama tidak boleh dipaksa menjadi wajib.
        Schema::table('contacts', fn (Blueprint $table) => $table->dropColumn('unsubscribed_at'));
    }
};
