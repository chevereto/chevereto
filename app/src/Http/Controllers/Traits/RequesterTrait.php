<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Traits;

use Chevereto\Authorization\RoleBit;
use Chevereto\Http\Requester;

/**
 * Requires the using class to provide a `$requester` property.
 *
 * @property Requester $requester
 */
trait RequesterTrait
{
    private function isContentManager(): bool
    {
        $mask = RoleBit::Admin->value | RoleBit::Manager->value;

        return ($this->requester->roles->mask() & $mask) !== 0;
    }
}
