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

namespace Chevereto\User;

use Iterator;
use IteratorAggregate;

final class UserBackground implements IteratorAggregate
{
    public function __construct(
        public readonly string $filename,
        public readonly string $url,
        public readonly UserAsset $medium
    ) {
    }

    /**
     * @return Iterator<string, string>
     */
    public function getIterator(): Iterator
    {
        yield 'filename' => $this->filename;
        yield 'url' => $this->url;
        yield 'medium' => [...$this->medium];
    }
}
