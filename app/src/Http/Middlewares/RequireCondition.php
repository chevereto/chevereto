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

namespace Chevereto\Http\Middlewares;

use Chevere\Http\Attributes\Response;
use Chevere\Http\Interfaces\MiddlewareNameInterface;
use Chevere\Http\Status;
use Chevere\Http\Traits\MiddlewareNameWithArgumentsTrait;
use Chevereto\Condition\Conditions;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

// #[Response(
//     new Status(403)
// )]
final class RequireCondition implements MiddlewareInterface
{
    use MiddlewareNameWithArgumentsTrait;

    public const ERROR = 'condition.mismatch';

    private int $code;

    private string $message;

    /**
     * @var array<string, mixed>
     */
    private array $array;

    public function __construct(
        private Psr17Factory $psr17Factory,
        private Conditions $conditions
    ) {
    }

    public function setUp(
        int $code,
        string $message,
        bool ...$condition
    ): void {
        $this->code = $code;
        $this->message = $message;
        $this->array = $condition;
    }

    public static function with(
        int $code,
        string $message,
        bool ...$condition
    ): MiddlewareNameInterface {
        return static::middlewareName(...get_defined_vars());
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $this->assertSetUp();
        foreach ($this->array as $key => $value) {
            if ($this->conditions->get($key) !== $value) {
                return $this->getResponse();
            }
        }

        return $handler->handle($request);
    }

    private function getResponse(): ResponseInterface
    {
        return $this->psr17Factory
            ->createResponse($this->code)
            ->withAddedHeader('X-Error', self::ERROR)
            ->withAddedHeader('X-Message', $this->message);
    }

    private function assertSetUp(): void
    {
        if (! isset($this->code, $this->message, $this->array)) {
            throw new LogicException('Middleware not set up');
        }
    }
}
