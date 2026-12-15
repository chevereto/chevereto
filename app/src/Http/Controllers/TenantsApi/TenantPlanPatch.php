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
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ParameterInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Tenants\Tenants;
use function Chevere\Parameter\arrayp;

#[Response(
    new Status(204, 404),
)]
#[Description('Update a tenant plan.')]
class TenantPlanPatch extends Controller
{
    public function __construct(
        private Tenants $tenants,
    ) {
    }

    public function __invoke(string $id): void
    {
        try {
            $this->tenants->getPlan($id);
            $this->tenants->editPlan(
                planId: $id,
                limits: $this->bodyParsed()->optional('limits')?->array(),
                env: $this->bodyParsed()->optional('env')?->array()
            );
        } catch (NotFoundException) {
            throw new ControllerException(
                'Tenant plan not found',
                404
            );
        }
    }

    public static function acceptBody(): ParameterInterface
    {
        return arrayp(
            limits: arrayp(),
            env: arrayp()
        )
            ->withMakeOptional()
            ->withOptionalMinimum(1);
    }
}
