<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Exceptions;

use Chevere\Standard\Errors;
use Chevere\Standard\Interfaces\ErrorsInterface;
use Throwable;

class NotFoundException extends ServiceException
{
    public function __construct(
        string $message = '',
        int $code = 404,
        ?Throwable $previous = null,
        ErrorsInterface $errors = new Errors(),
    ) {
        parent::__construct($message, $code, $previous, $errors);
    }
}
