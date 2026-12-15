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

use Chevere\Authorization\RolesMask;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Status;
use Chevereto\Http\Middlewares\Traits\RequireRoleTrait;
use Chevereto\Http\Requester;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[Response(
    new Status(403)
)]
final class RequireRole implements MiddlewareInterface
{
    use RequireRoleTrait;

    public function __construct(
        private Psr17Factory $psr17Factory,
        private RolesMask $rolesMask,
        private Requester $requester,
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $requiredMask = $this->roles->mask();
        if (($this->requester->roles->mask() & $requiredMask) !== $requiredMask) {
            return $this->psr17Factory
                ->createResponse(403)
                ->withHeader('X-Error', self::ERROR)
                ->withHeader(
                    'X-Message',
                    'You do not have permission to access this resource.'
                );
        }

        return $handler->handle($request);
    }
}
