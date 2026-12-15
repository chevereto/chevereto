<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Condition;

final class Conditions
{
    public readonly array $conditions;

    public function __construct(bool ...$condition)
    {
        $this->conditions = $condition;
    }

    public function get(string $name): bool
    {
        return $this->conditions[$name] ?? false;
    }
}
