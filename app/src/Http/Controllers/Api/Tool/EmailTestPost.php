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
use Chevere\Parameter\Interfaces\StringParameterInterface;
use Chevereto\Http\ErrorSurface;
use Throwable;
use function Chevere\Parameter\string;
use function Chevereto\Legacy\G\datetime;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\send_mail;

#[Response(
    new Status(200, 422, 500),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Send a test email.')]
class EmailTestPost extends Controller
{
    public function __invoke(): void
    {
        $email = $this->body()->string();

        try {
            send_mail(
                $email,
                _s('Test email from %s @ %t', [
                    '%s' => getSetting('website_name'),
                    '%t' => datetime(),
                ]),
                '<p>' . _s('This is just a test') . '</p>'
            );
        } catch (Throwable $e) {
            $surface = new ErrorSurface($e);

            throw new ControllerException($e->getMessage(), $surface->code);
        }
    }

    public static function acceptBody(): StringParameterInterface
    {
        return string();
    }
}
