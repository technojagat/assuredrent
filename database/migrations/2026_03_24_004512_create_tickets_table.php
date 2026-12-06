<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            
            // User relationships
            $table->unsignedBigInteger('user_id'); // Who raised the ticket (landlord or tenant)
            $table->string('user_role'); // 'landlord' or 'tenant'
            
            // Ticket details
            $table->string('issue_type');
            $table->text('description');
            $table->string('document_path')->nullable();
            
            // Status tracking
            $table->enum('status', ['open', 'closed'])->default('open');
            
            // Admin replies
            $table->text('admin_reply')->nullable();
            $table->unsignedBigInteger('replied_by')->nullable(); // Admin user ID
            $table->timestamp('replied_at')->nullable();
            
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('replied_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes for performance
            $table->index(['user_id', 'status']);
            $table->index('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};