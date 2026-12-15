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

namespace Chevereto\Exceptions;

use Chevere\Standard\Exception;

/**
 * Exception thrown at service layer to denote a known exception.
 */
class ServiceException extends Exception
{
}
