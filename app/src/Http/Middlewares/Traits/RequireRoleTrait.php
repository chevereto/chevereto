<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Middlewares\Traits;

use Chevere\Authorization\Interfaces\RolesInterface;
use Chevere\Authorization\Roles;
use Chevere\Authorization\RolesMask;
use Chevere\Http\Interfaces\MiddlewareNameInterface;
use Chevere\Http\Traits\MiddlewareNameWithArgumentsTrait;
use Chevereto\Authorization\RoleName;

trait RequireRoleTrait
{
    use MiddlewareNameWithArgumentsTrait;

    public const ERROR = 'role.denied';

    private RolesInterface $roles;

    private RolesMask $rolesMask;

    public function setUp(
        RoleName $role,
        RoleName ...$roles
    ): void {
        $collect = [];
        foreach (array_unique([$role, ...$roles], SORT_REGULAR) as $item) {
            $collect[] = $this->rolesMask->roles()->find($item->value);
        }
        $this->roles = new Roles(...$collect);
    }

    /**
     * @param RoleName $role Required role to enable access
     * @param RoleName ...$roles Additional required roles to enable access
     */
    public static function with(
        RoleName $role,
        RoleName ...$roles
    ): MiddlewareNameInterface {
        return static::middlewareName(
            ...array_unique([$role, ...$roles], SORT_REGULAR)
        );
    }
}
