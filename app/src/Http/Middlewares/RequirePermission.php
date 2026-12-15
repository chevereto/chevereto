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

use Chevere\Authorization\Interfaces\PermissionInterface;
use Chevere\Authorization\Interfaces\PermissionsInterface;
use Chevere\Authorization\PermissionException;
use Chevere\Authorization\Permissions;
use Chevere\Authorization\RolesMask;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Interfaces\MiddlewareNameInterface;
use Chevere\Http\Status;
use Chevere\Http\Traits\MiddlewareNameWithArgumentsTrait;
use Chevereto\Http\Requester;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[Response(
    new Status(403)
)]
final class RequirePermission implements MiddlewareInterface
{
    use MiddlewareNameWithArgumentsTrait;

    public const ERROR = 'permission.denied';

    private PermissionsInterface $permissions;

    public function __construct(
        private Psr17Factory $psr17Factory,
        private RolesMask $rolesMask,
        private Requester $requester,
    ) {
    }

    public function setUp(PermissionInterface ...$permission): void
    {
        $this->permissions = new Permissions(...$permission);
    }

    public static function with(
        PermissionInterface ...$permission
    ): MiddlewareNameInterface {
        return static::middlewareName(...$permission);
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        if (! $this->requester->hasPermission(...$this->permissions)) {
            return $this->psr17Factory
                ->createResponse(403)
                ->withHeader('X-Error', self::ERROR)
                ->withHeader(
                    'X-Message',
                    'You do not have permission to access this resource.'
                );
        }

        return $handler->handle($request);
        // try {
        //     $this->rolesMask->__invoke(
        //         $this->requestUser->roles->mask(),
        //         ...$this->permissions
        //     );

        //     return $handler->handle($request);
        // } catch (PermissionException) {
        //     return $this->psr17Factory
        //         ->createResponse(403)
        //         ->withHeader('X-Error', self::ERROR)
        //         ->withHeader(
        //             'X-Message',
        //             'You do not have permission to access this resource.'
        //         );
        // }
    }
}
