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
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Controllers\Api\User\Abstracts\UserAssetUploadAbstract;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\string;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Upload an image as the avatar of a user.')]
class UserAvatarPost extends UserAssetUploadAbstract
{
    protected function assetName(): string
    {
        return 'avatar';
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            url: string(),
        );
    }
}
