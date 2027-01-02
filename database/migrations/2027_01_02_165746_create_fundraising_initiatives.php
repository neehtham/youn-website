<?php

use App\Models\EventDonationOpportunity;
use App\Models\FundraisingCampaign;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fundraising_campaigns', function (Blueprint $table): void {
            $this->initiativeColumns($table);
            $table->unique('slug');
            $table->json('description')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('feedback_enabled')->default(false);
        });

        Schema::create('event_donation_opportunities', function (Blueprint $table): void {
            $this->initiativeColumns($table);
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->unique(['event_id', 'slug']);
            $table->text('description')->nullable();
            $table->dateTime('inquiry_deadline_at')->nullable();
        });

        Schema::create('campaign_media_asset', function (Blueprint $table): void {
            $table->foreignId('fundraising_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sort_order');
            $table->primary(['fundraising_campaign_id', 'media_asset_id'], 'campaign_media_asset_primary');
        });

        Schema::create('fundraising_progress_logs', function (Blueprint $table): void {
            $table->id();
            $table->morphs('fundraisable', 'fundraising_progress_initiative_index');
            $table->decimal('previous_amount', 14, 2);
            $table->decimal('new_amount', 14, 2);
            $table->char('currency', 3);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });

        Schema::table('donation_inquiries', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fundraising_campaign_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_donation_opportunity_id')->nullable()
                ->constrained(indexName: 'donation_inquiry_opportunity_fk')->restrictOnDelete();
            $table->string('initiative_title')->nullable();
            $table->string('event_title')->nullable();
        });
    }

    private function initiativeColumns(Blueprint $table): void
    {
        $table->id();
        $table->string('title');
        $table->string('slug');
        $table->decimal('target_amount', 14, 2)->nullable();
        $table->decimal('current_amount_raised', 14, 2)->default(0);
        $table->char('currency', 3)->nullable();
        $table->boolean('is_open')->default(true);
        $table->foreignId('cover_media_asset_id')->nullable()->constrained('media_assets')->restrictOnDelete();
        $table->jsonTranslatable();
        $table->json('published_snapshot')->nullable();
        $table->timestamp('published_at')->nullable()->index();
        $table->boolean('has_pending_changes')->default(false);
        $table->softDeletes();
        $table->timestamps();
    }

    public function down(): void
    {
        Schema::table('donation_inquiries', function (Blueprint $table): void {
            $table->dropForeign('donation_inquiry_opportunity_fk');
            $table->dropColumn('event_donation_opportunity_id', 'initiative_title', 'event_title');
            $table->dropConstrainedForeignId('fundraising_campaign_id');
            $table->dropConstrainedForeignId('event_id');
        });

        DB::table('media_asset_usages')->whereIn('usable_type', [
            FundraisingCampaign::class, EventDonationOpportunity::class,
        ])->delete();

        foreach (['fundraising_progress_logs', 'campaign_media_asset', 'event_donation_opportunities', 'fundraising_campaigns'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
