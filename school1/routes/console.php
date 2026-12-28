<?php

use App\Support\AcademicIntegrityCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('school:check-integrity', function (AcademicIntegrityCheck $check): int {
    $blocking = $check->blockingIssues();
    $rows = [];

    foreach ($blocking as $label => $count) {
        $rows[] = [$label, $count, $count ? 'Blocks migration' : 'OK'];
    }
    foreach ($check->enrollmentIssues() as $label => $count) {
        $rows[] = [$label, $count, $count ? 'Review' : 'OK'];
    }

    $this->table(['Check', 'Count', 'Status'], $rows);

    return array_filter($blocking) ? 1 : 0;
})->purpose('Report academic integrity conflicts without changing records');
