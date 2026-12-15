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
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\IterableParameterInterface;
use Chevereto\Tenants\Tenant;
use Chevereto\Tenants\Tenants;
use function Chevere\Parameter\iterable;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List all tenants.')]
class TenantsGet extends Controller
{
    public function __construct(
        private Tenants $tenants,
    ) {
    }

    public function __invoke(): array
    {
        return array_map(
            fn (Tenant $tenant): array => $tenant->toArray(),
            $this->tenants->getTenants()
        );
    }

    public static function acceptReturn(): IterableParameterInterface
    {
        return iterable(Tenant::parameter());
    }
}
