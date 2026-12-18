<?php

use App\Support\ExpireSalesOrderDrafts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sales-orders:expire-drafts {--dry-run : Preview only; do not delete or release stock}', function () {
    $dryRun = (bool) $this->option('dry-run');
    $result = app(ExpireSalesOrderDrafts::class)->allBranches($dryRun);
    $this->info(($dryRun ? 'Eligible' : 'Expired').' drafts: '.$result['expired'].'; failed: '.$result['failed']);

    return $result['failed'] > 0 ? 1 : 0;
})->purpose('Soft delete unprocessed SO drafts after 12 hours and release their stock reservations');

Schedule::command('sales-orders:expire-drafts')->everyMinute()->withoutOverlapping(10);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();
