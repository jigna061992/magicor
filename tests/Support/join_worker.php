<?php

// Run by ConcurrentJoinTest in several processes at once: php join_worker.php <memberId> <sponsorId> <startAt>

use App\Models\User;
use App\Services\Referral\MemberJoinService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $memberId, $sponsorId, $startAt] = $argv;
$member = User::findOrFail($memberId);
$sponsor = User::findOrFail($sponsorId);

// Everyone starts at the same instant.
usleep((int) max(0, ((float) $startAt - microtime(true)) * 1_000_000));

try {
    $app->make(MemberJoinService::class)->join($member, $sponsor);
    echo 'ok';
} catch (Throwable $e) {
    echo class_basename($e).': '.substr($e->getMessage(), 0, 160);
    exit(1);
}
