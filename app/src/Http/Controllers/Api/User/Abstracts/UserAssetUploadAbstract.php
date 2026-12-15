<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\User\Abstracts;

use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Http\ErrorSurface;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\User\GetUserByIdEditable;
use Throwable;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\file;
use function Chevere\Parameter\string;

abstract class UserAssetUploadAbstract extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable,
        private Requester $requester
    ) {
    }

    public function __invoke(string $id): array
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }

        // try {
        return UserService::uploadPicture(
            $user,
            $this->assetName(),
            $this->files()->required('file')->array(),
            $this->requester
        );
        // } catch (Throwable $e) {
        //     throw new ControllerException(...new ErrorSurface($e));
        // }
    }

    public static function acceptFiles(): ArrayParameterInterface
    {
        return arrayp(
            file: file(
                type: string('#^image\/*#'),
            ),
        );
    }

    abstract protected function assetName(): string;
}
