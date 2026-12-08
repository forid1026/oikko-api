<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website content for the Oikko frontend (oikko-nuxt).
 * Every list has sort_order (small first) and an on/off switch, so the admin decides what the website shows.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Project / gallery categories: education, food, clothing, disaster, environment, selfreliance.
        // "key" is what the frontend uses for colours and icons, so it stays fixed once created.
        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('label');
            $table->string('color', 30)->default('blue');
            $table->string('icon', 30)->default('book');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('text')->nullable();
            $table->string('button_text')->nullable();
            $table->string('button_url')->nullable();
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('ongoing'); // ongoing | completed
            $table->string('date')->nullable();               // free text: 2024-03-15, ২০২৪, ১৫ মার্চ ২০২৪
            $table->string('location')->nullable();
            $table->string('beneficiaries')->nullable();      // free text: ১,২০০ জন
            $table->text('summary')->nullable();
            $table->text('goal')->nullable();
            $table->json('outcomes')->nullable();
            $table->longText('content')->nullable();
            $table->string('cover')->nullable();
            $table->string('cover_alt')->nullable();
            $table->json('gallery')->nullable();
            $table->json('team')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->string('meta_title')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        Schema::create('funds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete(); // empty = general fund
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('image')->nullable();
            $table->string('alt');
            $table->string('caption')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('role')->nullable();
            $table->string('group', 20)->default('member'); // founder | executive | member
            $table->string('photo')->nullable();
            $table->string('facebook')->nullable();
            $table->text('quote')->nullable();
            $table->string('focus', 30)->nullable();       // face position, e.g. "58% 20%"
            $table->decimal('zoom', 4, 2)->nullable();      // e.g. 1.35
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->string('year', 20);
            $table->string('title');
            $table->text('text')->nullable();
            $table->string('color', 20)->default('blue'); // blue | green | sky | orange | pink
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('join_types', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique(); // regular-donor | volunteer | promoter
            $table->string('title');
            $table->text('text')->nullable();
            $table->string('icon', 30)->default('heart');
            $table->string('tone', 20)->default('blue');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // bKash / Nagad / Rocket numbers on the donate page
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique(); // bkash | nagad | rocket
            $table->string('name');
            $table->string('number');            // shown on the page (Bangla digits are fine)
            $table->string('copy_value');        // copied to the clipboard (English digits)
            $table->string('account_type')->nullable();
            $table->string('tone', 20)->default('pink');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // "What your money does" cards on the donate page
        Schema::create('impact_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('amount');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Simple pages: privacy policy, terms ...
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('meta_title')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        // Site info, founder, donation texts, video: grouped key/value rows (see App\Support\SettingGroups)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40);
            $table->string('key', 80);
            $table->longText('value')->nullable();
            $table->timestamps();
            $table->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        foreach (['settings', 'pages', 'impact_tiers', 'payment_methods', 'join_types', 'partners', 'milestones',
            'team_members', 'gallery_items', 'funds', 'projects', 'sliders', 'project_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
