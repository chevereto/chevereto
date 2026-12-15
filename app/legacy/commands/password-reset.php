<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\UserService;
use function Chevere\Standard\randomString;

$opts = getopt('C:u:x:') ?: [];
$missing = [];
if (! isset($opts['u'])) {
    echo '[Error] Missing username' . "\n";
    exit(255);
}
$password = $opts['x'] ?? randomString(24);
if (! preg_match('/' . Settings::USER_PASSWORD_PATTERN . '/', $password)) {
    echo '[Error] Invalid password' . "\n";
    exit(255);
}

$user = UserService::getSingle($opts['u'], 'username');
if ($user === []) {
    echo '[Error] User not found' . "\n";
    exit(2);
}
$changed = Login::changePassword(
    userId: $user['id'],
    password: $password,
    update_session: false
);
if (! $changed) {
    // echo "[NOTICE] User doesn't have a password" . "\n";
    $added = Login::addPassword(
        userId: $user['id'],
        password: $password,
        update_session: false
    );
    if (! $added) {
        echo '[Error] Failed to add password' . "\n";
        exit(255);
    }
}
echo $password . "\n";
exit(0);
