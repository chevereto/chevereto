<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Tool;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\string;
use function Chevereto\Legacy\checkUpdates;

#[Response(
    new Status(200, 503),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Check chevereto.com for the latest release.')]
class UpdateCheckPost extends Controller
{
    public function __invoke(): array
    {
        return checkUpdates()
            ?? throw new ControllerException('Unable to check for updates', 503);
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            current_version: string(),
            release_notes: string(),
        );
    }
}
