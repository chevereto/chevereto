<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevereto\Http\Middlewares;

use Chevere\Http\Attributes\Response;
use Chevere\Http\Status;
use Chevereto\Http\Requester;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[Response(
    new Status(401)
)]
final class RequireAuthenticated implements MiddlewareInterface
{
    public const ERROR = 'auth.required';

    public function __construct(
        private Psr17Factory $psr17Factory,
        private Requester $requester,
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        if ($this->requester->id !== 0) {
            return $handler->handle($request);
        }

        return $this->psr17Factory
            ->createResponse(401)
            ->withHeader('X-Error', self::ERROR)
            ->withHeader(
                'X-Message',
                'Authentication is required to access this resource.'
            );
    }
}
