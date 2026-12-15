<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\TenantsApi;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Tenants\Tenants;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Get a tenant plan.')]
class TenantPlanGet extends Controller
{
    public function __construct(
        private Tenants $tenants,
    ) {
    }

    public function __invoke(string $id): array
    {
        try {
            return $this->tenants
                ->getPlan(planId: $id)
                ->toArray();
        } catch (NotFoundException) {
            throw new ControllerException(
                'Tenant plan not found',
                404
            );
        }
    }
}
