<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 30-11-26: Landlord onboarding profile + Government ID documents tables
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('landlord_profiles')) {
            Schema::create('landlord_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('status', 50)->default('Incomplete')->index();
                $table->date('date_of_birth')->nullable();
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('kyc_acknowledgment_id')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->string('submission_timezone', 64)->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('landlord_documents')) {
            Schema::create('landlord_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 50);
                $table->unsignedTinyInteger('slot')->nullable();
                $table->string('doc_name', 191)->nullable();
                $table->string('file_path', 255);
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'category', 'slot']);
            });
        }

        // Backfill existing landlord accounts as Approved so live landlords are not locked out
        $existingLandlords = DB::table('users')
            ->where('role', 'landlord')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('landlord_profiles')
                    ->whereColumn('landlord_profiles.user_id', 'users.id');
            })
            ->get(['id', 'created_at']);

        $now = now();
        foreach ($existingLandlords as $landlord) {
            DB::table('landlord_profiles')->insert([
                'user_id'      => $landlord->id,
                'status'       => 'Approved',
                'submitted_at' => $landlord->created_at ?: $now,
                'approved_at'  => $now,
                'created_at'   => $landlord->created_at ?: $now,
                'updated_at'   => $now,
            ]);
        }

        // Seed default Landlord KYC Verification acknowledgement item if none exists yet
        if (Schema::hasTable('required_documents')) {
            $hasLandlordKyc = DB::table('required_documents')
                ->where('context', 'landlord_kyc_verification')
                ->exists();

            if (!$hasLandlordKyc) {
                $tenantKycItem = DB::table('required_documents')
                    ->where('context', 'tenant_kyc_verification')
                    ->orderBy('sort_order')
                    ->first();

                DB::table('required_documents')->insert([
                    'context'     => 'landlord_kyc_verification',
                    'label'       => $tenantKycItem->label ?? 'Terms & Conditions for Identity Verification',
                    'description' => $tenantKycItem->description ?? 'I consent to identity verification via Didit to verify my government-issued ID and personal details on AssuredRent.',
                    'sort_order'  => 1,
                    'is_active'   => true,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('required_documents')) {
            DB::table('required_documents')->where('context', 'landlord_kyc_verification')->delete();
        }
        Schema::dropIfExists('landlord_documents');
        Schema::dropIfExists('landlord_profiles');
    }
};
