<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 29-08-26: backs the landlord dashboard's notification box.
 *
 * Notifications themselves are NOT stored -- they are derived live from domain state
 * (pending applications, completed checks, signed agreements, moderated properties), so a
 * notification disappears on its own once the underlying item is handled. This table only
 * records the ones a landlord has explicitly dismissed, keyed by a stable string built from
 * the source row (e.g. "app:57", "prop:2051:approved"), so a dismissal survives logout and
 * follows the user across devices.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_dismissals')) {
            return;
        }

        Schema::create('notification_dismissals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('notification_key', 191);
            $table->timestamps();

            $table->unique(['user_id', 'notification_key'], 'notif_dismissals_user_key_unique');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_dismissals');
    }
};
