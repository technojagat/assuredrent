<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_ratings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('landlord_id');
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('tenant_application_id');
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment')->nullable();   // up to 2000 chars (enforced in validation)
            $table->timestamp('rated_at')->nullable();
            $table->timestamps();

            // enforce "one rating per landlord per application"
            $table->unique(['landlord_id', 'tenant_application_id'], 'unique_landlord_app');

            // helpful indexes
            $table->index(['tenant_id', 'property_id']);
            $table->index(['tenant_application_id', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_ratings');
    }
};
