<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_complaints', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('landlord_id');
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('tenant_application_id');
            $table->string('document_path', 512);
            $table->text('remark')->nullable();
            $table->date('complaint_date'); // auto-set = today
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();

            $table->index(['tenant_id', 'property_id']);
            $table->index(['tenant_application_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_complaints');
    }
};
