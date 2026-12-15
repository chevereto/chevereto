<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Account;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Http\Controllers\Api\User\UserGet;
use Chevereto\Http\Controllers\Api\User\UserSettingsGet;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\UserService;
use function Chevere\Parameter\int;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Get the account information of the currently authenticated user.')]
class AccountGet extends Controller
{
    public function __construct(
        private Requester $requester
    ) {
    }

    public function __invoke(): array
    {
        return UserService::getSingle($this->requester->id)
            ?: throw new NotFoundException();
    }

    /**
     * Public profile (UserGet) + own settings (UserSettingsGet) + account state.
     * Fields not declared here (registration_ip, role_bitmask, raw id, ...) are
     * dropped by the return assertion.
     */
    public static function acceptReturn(): ArrayParameterInterface
    {
        return UserGet::acceptReturn()
            ->withRequired(...UserSettingsGet::acceptReturn()->parameters())
            ->withRequired(notifications_unread: int());
    }
}
