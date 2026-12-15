<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use function Chevere\Translate\__;
use function Chevere\Translate\__n;
use function Chevere\Translate\__np;
use function Chevere\Translate\__p;

function _s(string $message, $args = null): string
{
    try {
        $message = __($message);
    } catch (Error) {
        return $message;
    }
    if ($message && $args !== null) {
        $fn = is_array($args) ? 'strtr' : 'sprintf';
        $message = $fn($message, $args);
    }

    return $message;
}

function _n(string $singular, string $plural, string|int $count): string
{
    $count = (int) $count;

    try {
        return __n($singular, $plural, $count);
    } catch (Error) {
        return $count === 1 ? $singular : $plural;
    }
}

function _p(string $context, string $message, $args = null): string
{
    try {
        $message = __p($context, $message);
    } catch (Error) {
        return $message;
    }
    if ($message && $args !== null) {
        $fn = is_array($args) ? 'strtr' : 'sprintf';
        $message = $fn($message, $args);
    }

    return $message;
}

function _np(string $context, string $singular, string $plural, string|int $count): string
{
    $count = (int) $count;

    try {
        return __np($context, $singular, $plural, $count);
    } catch (Error) {
        return $count === 1 ? $singular : $plural;
    }
}

/**
 * @deprecated
 */
function _se(string $message, $args = null): void
{
    echo _s($message, $args);
}

/**
 * @deprecated
 */
function _ne(string $singular, string $plural, string|int $count): void
{
    echo _n($singular, $plural, $count);
}
