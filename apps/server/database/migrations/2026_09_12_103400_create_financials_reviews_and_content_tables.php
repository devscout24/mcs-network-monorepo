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
        // 1. Payment Methods (Bank details encrypted for engineers)
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->string('account_holder_name');
            $table->string('bank_name');
            $table->text('account_number'); // Encrypted string
            $table->text('sort_code'); // Encrypted string
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // 2. Earnings per completed job
        Schema::create('earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('service_jobs')->cascadeOnDelete();
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0.00);
            $table->decimal('net_amount', 10, 2);
            $table->string('status')->default('pending')->index(); // 'pending', 'available', 'paid'
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // 3. Payout Requests
        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('reference_number', 30)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending')->index(); // 'pending', 'approved', 'rejected', 'processed'
            $table->text('admin_notes')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // 4. Customer Reviews (Token-based post-completion)
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->unique()->constrained('service_jobs')->cascadeOnDelete();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique(); // Single-use secure token
            $table->tinyInteger('overall_rating')->nullable(); // 1 to 5
            $table->tinyInteger('punctuality_rating')->nullable();
            $table->tinyInteger('quality_rating')->nullable();
            $table->tinyInteger('communication_rating')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        // 5. Article Categories
        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // 6. News & Content Articles
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('article_categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('featured_image')->nullable();
            $table->string('author_name')->default('MCS Network Team');
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->integer('views_count')->default(0);
            $table->timestamps();
        });

        // 7. Contact Inquiries / Lead Generation
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 8. Newsletter Subscribers
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_categories');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('earnings');
        Schema::dropIfExists('payment_methods');
    }
};
