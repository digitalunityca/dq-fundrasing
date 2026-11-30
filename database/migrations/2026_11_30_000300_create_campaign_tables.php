<?php

use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\School;
use App\Models\Size;
use App\Models\Store;
use App\Models\Student;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Store::class)->constrained();
            $table->foreignIdFor(School::class)->constrained();
            $table->string('name');
            $table->string('slug')->unique(); // subdomain, locked once started
            $table->text('message_fr')->nullable();
            $table->text('message_en')->nullable();
            $table->date('sale_starts_on');
            $table->date('sale_ends_on');
            $table->date('pickup_starts_on');
            $table->date('pickup_ends_on');
            $table->decimal('earned_percentage', 5, 2);
            $table->string('status')->default('draft')->index();
            // Payout to the school, paid outside the system.
            $table->unsignedInteger('payout_amount_cents')->nullable();
            $table->date('payout_date')->nullable();
            $table->string('payout_method')->nullable();
            $table->text('payout_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('campaign_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Campaign::class)->constrained();
            $table->foreignIdFor(Design::class)->constrained();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['campaign_id', 'design_id']);
        });

        Schema::create('campaign_design_size', function (Blueprint $table) {
            $table->foreignIdFor(CampaignDesign::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Size::class)->constrained()->cascadeOnDelete();
            $table->primary(['campaign_design_id', 'size_id']);
        });

        Schema::create('campaign_design_flavour', function (Blueprint $table) {
            $table->foreignIdFor(CampaignDesign::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Flavour::class)->constrained()->cascadeOnDelete();
            $table->primary(['campaign_design_id', 'flavour_id']);
        });

        // No student names: the system generates one random code per student,
        // and that code is the referral link printed on the QR.
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Campaign::class)->constrained();
            $table->string('code', 6)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('qr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Campaign::class)->constrained();
            $table->foreignIdFor(Student::class)->constrained();
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_scans');
        Schema::dropIfExists('students');
        Schema::dropIfExists('campaign_design_flavour');
        Schema::dropIfExists('campaign_design_size');
        Schema::dropIfExists('campaign_designs');
        Schema::dropIfExists('campaigns');
    }
};
