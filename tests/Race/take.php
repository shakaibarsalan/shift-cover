<?php

/**
 * One of several processes that press the button at the same moment.
 * php take.php <moment> yes|no <person> <request>
 */

use App\Actions\Refused;
use App\Actions\SayNo;
use App\Actions\SayYes;
use App\Models\CoverRequest;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $moment, $answer, $person, $request] = $argv;
$person = User::findOrFail($person);
$request = CoverRequest::findOrFail($request);
usleep(max(0, (int) (((float) $moment - microtime(true)) * 1e6)));

try {
    $answer === 'yes' ? $app->make(SayYes::class)($person, $request) : $app->make(SayNo::class)($person, $request);
    echo 'done';
} catch (Refused $refused) {
    echo $refused->getMessage();
}
