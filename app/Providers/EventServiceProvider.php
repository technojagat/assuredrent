<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
  // add/update by tanmay das 29-08-26: these three listeners used to be registered here.
  // Laravel 11+ ALSO auto-discovers every listener in app/Listeners by its typed handle()
  // argument, so each one was registered twice and every IncomeVerificationCompleted sent
  // the tenant, landlord and admin emails twice. Auto-discovery is now the single source of
  // registration -- do NOT re-add entries here for listeners that live in app/Listeners.
  // A listener outside that directory would still need registering (here, or in boot()).
  protected $listen = [];

  public function boot(): void
  {
    //
  }
}
