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

use InvalidArgumentException;

enum CacheType: string
{
    case LISTING = 'l';
    case IMAGE = 'i';
    case ALBUM = 'a';
    case USER = 'u';
    case TAG = 't';

    public const FILE = self::IMAGE;

    public static function fromContext(string $context): self
    {
        return match ($context) {
            'listing' => self::LISTING,
            'image', 'file' => self::IMAGE,
            'album' => self::ALBUM,
            'user' => self::USER,
            'tag' => self::TAG,
            default => throw new InvalidArgumentException(
                sprintf('Invalid cache context "%s"', $context)
            ),
        };
    }
}
