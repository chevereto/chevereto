<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Vars;

use BadMethodCallException;
use Chevereto\Vars\Traits\ImmutableMapTrait;

final class RequestHeadersVar
{
    use ImmutableMapTrait;

    private static self $instance;

    public function __construct(array $array)
    {
        $this->assertNoInstance();
        $headers = [];
        foreach ($array as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $key = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$key] = $value;
            }
        }
        static::$array = $headers;
        static::$instance = $this;
    }

    public static function instance(): self
    {
        if (! isset(static::$instance)) {
            throw new BadMethodCallException();
        }

        return static::$instance;
    }

    public function get(string $key, $default = null): ?string
    {
        $key = mb_strtolower($key);

        return static::$array[$key] ?? $default;
    }
}
