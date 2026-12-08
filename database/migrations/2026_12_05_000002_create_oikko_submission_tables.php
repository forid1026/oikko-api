<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Forms sent from the website (they replace Formspree / mailto).
 * Every row has a status and a private admin note for follow-up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('contact', 150);    // email or phone
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 20)->default('new');
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('join_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type_title')->nullable(); // kept even if the join type is deleted later
            $table->string('name', 120);
            $table->string('contact', 150);
            $table->string('area', 150);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // A donor tells us they sent money (no money moves through this site)
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fund_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fund_title')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('method', 30);       // bkash | nagad | rocket | bank
            $table->string('trx_id', 100);
            $table->string('name', 120)->nullable(); // empty = wants to stay anonymous
            $table->string('contact', 150);
            $table->string('status', 20)->default('pending'); // pending | verified | rejected
            $table->text('admin_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('trx_id');
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150)->unique();
            $table->string('status', 20)->default('subscribed'); // subscribed | unsubscribed
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['newsletter_subscribers', 'donations', 'join_requests', 'contact_messages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
