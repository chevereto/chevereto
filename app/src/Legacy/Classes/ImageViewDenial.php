<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\Classes;

/**
 * Reason why a requester can't view an image.
 */
enum ImageViewDenial
{
    case NotFound;
    case Forbidden;
    case LoginRequired;
    case PasswordRequired;
}
