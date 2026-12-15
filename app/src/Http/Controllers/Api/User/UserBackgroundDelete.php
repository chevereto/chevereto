<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\User;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Http\Controllers\Api\User\Abstracts\UserAssetDeleteAbstract;

#[Response(
    new Status(204, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete the profile background image of a user.')]
class UserBackgroundDelete extends UserAssetDeleteAbstract
{
    protected function assetName(): string
    {
        return 'background';
    }
}
