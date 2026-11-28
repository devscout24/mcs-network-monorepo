<?php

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
        // 1. Standalone Reusable Collections / Repeater Groups
        Schema::create('content_collections', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('Unique machine key e.g. trust_badges, faqs, why_choose, stats');
            $table->string('name')->comment('Human friendly label e.g. Global Trust Badges & Features Strip');
            $table->text('description')->nullable()->comment('Admin note explaining where this repeater is used');
            $table->string('icon')->nullable()->comment('Icon identifier or svg preview');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Individual Repeater Items within a Collection
        Schema::create('content_collection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_collection_id')
                ->constrained('content_collections')
                ->cascadeOnDelete();
            $table->string('title')->comment('Primary card title or FAQ question');
            $table->string('subtitle')->nullable()->comment('Secondary badge, step or category');
            $table->text('description')->nullable()->comment('Card description or FAQ answer');
            $table->string('icon_url', 500)->nullable()->comment('SVG icon path or image URL');
            $table->string('image_url', 500)->nullable()->comment('Full preview image if applicable');
            $table->string('link_url', 500)->nullable()->comment('Optional destination URL');
            $table->string('link_text')->nullable()->comment('Button or link text e.g. Learn More');
            $table->string('badge_text')->nullable()->comment('Pill badge e.g. Popular, Verified, Free');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable()->comment('Optional extra attributes');
            $table->timestamps();

            $table->index(['content_collection_id', 'sort_order']);
        });

        // 3. Link page sections optionally to a reusable collection
        Schema::table('page_sections', function (Blueprint $table) {
            $table->foreignId('content_collection_id')
                ->nullable()
                ->after('page_id')
                ->constrained('content_collections')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            $table->dropForeign(['content_collection_id']);
            $table->dropColumn('content_collection_id');
        });

        Schema::dropIfExists('content_collection_items');
        Schema::dropIfExists('content_collections');
    }
};
