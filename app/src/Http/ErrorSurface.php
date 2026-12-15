<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http;

use Chevere\Http\Interfaces\StatusCodesInterface;
use Iterator;
use IteratorAggregate;
use Throwable;

class ErrorSurface implements IteratorAggregate
{
    public readonly string $message;

    public readonly int $code;

    public readonly bool $canSurface;

    public function __construct(
        public readonly Throwable $throwable
    ) {
        $code = $throwable->getCode();
        $message = $throwable->getMessage();
        $this->canSurface = $code === 999 || ($code > 99 && $code < 600);
        if (! $this->canSurface) {
            $this->code = 500;
            $this->message = _s('Something went wrong');

            return;
        }
        $this->code = match (true) {
            $code >= 400 && $code < 600 => $code,
            default => 400,
        };
        $this->message = match ($message) {
            '' => StatusCodesInterface::CODES[$code]
                ?? _s('Client error'),
            default => $message,
        };
    }

    /**
     * @return Iterator<string, string|int>
     */
    public function getIterator(): Iterator
    {
        yield 'message' => $this->message;
        yield 'code' => $this->code;
    }
}
