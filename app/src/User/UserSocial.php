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

use Countable;
use Iterator;
use IteratorAggregate;

final class UserSocial implements IteratorAggregate, Countable
{
    public function __construct(
        public readonly string $username,
        public readonly string $url
    ) {
    }

    /**
     * @return Iterator<string, string>
     */
    public function getIterator(): Iterator
    {
        yield 'username' => $this->username;
        yield 'url' => $this->url;
    }

    public function count(): int
    {
        return 2;
    }
}
