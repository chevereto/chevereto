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

namespace Chevereto\Http\Routes\TenantsApi;

use Chevere\Router\Interfaces\RoutesInterface;
use Chevereto\Http\Controllers\TenantsApi\TenantDelete;
use Chevereto\Http\Controllers\TenantsApi\TenantGet;
use Chevereto\Http\Controllers\TenantsApi\TenantInstallPost;
use Chevereto\Http\Controllers\TenantsApi\TenantPatch;
use Chevereto\Http\Controllers\TenantsApi\TenantPlanDelete;
use Chevereto\Http\Controllers\TenantsApi\TenantPlanGet;
use Chevereto\Http\Controllers\TenantsApi\TenantPlanPatch;
use Chevereto\Http\Controllers\TenantsApi\TenantsAuthVerifyPost;
use Chevereto\Http\Controllers\TenantsApi\TenantsGet;
use Chevereto\Http\Controllers\TenantsApi\TenantsPlansGet;
use Chevereto\Http\Controllers\TenantsApi\TenantsPlansPost;
use Chevereto\Http\Controllers\TenantsApi\TenantsPost;
use Chevereto\Http\Controllers\TenantsApi\TenantUserPasswordResetPatch;
use Chevereto\Http\Middlewares\RestrictIpAccess;
use Chevereto\Http\Middlewares\SignedRequest;
use Chevereto\Http\Middlewares\TenantsApiKeyAuthorization;
use function Chevere\Router\route;
use function Chevere\Router\routes;
use function Chevereto\Vars\env;

final class Tenants
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/_/api/auth/verify',
                POST: TenantsAuthVerifyPost::class,
            ),
            route(
                '/_/api/tenants',
                POST: TenantsPost::class,
                GET: TenantsGet::class,
            ),
            route(
                '/_/api/tenants/{id}',
                GET: TenantGet::class,
                PATCH: TenantPatch::class,
                DELETE: TenantDelete::class,
            ),
            route(
                '/_/api/tenants/{id}/install',
                POST: TenantInstallPost::class,
            ),
            route(
                '/_/api/tenants/{id}/user-password-reset',
                PATCH: TenantUserPasswordResetPatch::class,
            ),
            route(
                '/_/api/tenants-plans',
                POST: TenantsPlansPost::class,
                GET: TenantsPlansGet::class,
            ),
            route(
                '/_/api/tenants-plans/{id}',
                GET: TenantPlanGet::class,
                PATCH: TenantPlanPatch::class,
                DELETE: TenantPlanDelete::class,
            ),
        )
            ->withAppendMiddleware(
                RestrictIpAccess::with(
                    ...array_filter(
                        array_map(
                            'trim',
                            explode(',', env()['CHEVERETO_TENANTS_API_IP_ALLOW_LIST'])
                        )
                    )
                ),
                TenantsApiKeyAuthorization::class,
                SignedRequest::with(
                    secret: env()['CHEVERETO_TENANTS_API_REQUEST_SECRET'],
                ),
            );
    }
}
