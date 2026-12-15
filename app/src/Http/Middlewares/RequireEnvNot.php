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

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Interfaces\MiddlewareNameInterface;
use Chevere\Http\Status;
use Chevere\Http\Traits\MiddlewareNameWithArgumentsTrait;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use function Chevereto\Vars\env;

#[Response(
    new Status(404)
)]
#[Description('Rejects the request when any of the given env keys matches its value.')]
final class RequireEnvNot implements MiddlewareInterface
{
    use MiddlewareNameWithArgumentsTrait;

    public const ERROR = 'env.match';

    private int $code;

    private string $message;

    /**
     * @var array<string, mixed>
     */
    private array $env;

    public function __construct(
        private Psr17Factory $psr17Factory,
    ) {
    }

    public function setUp(
        int $code,
        string $message,
        mixed ...$env
    ): void {
        $this->code = $code;
        $this->message = $message;
        $this->env = $env;
    }

    public static function with(
        int $code,
        string $message,
        mixed ...$env
    ): MiddlewareNameInterface {
        return static::middlewareName(...get_defined_vars());
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $this->assertSetUp();
        foreach ($this->env as $key => $value) {
            if ((env()[$key] ?? null) === $value) {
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
        if (! isset($this->code, $this->message, $this->env)) {
            throw new LogicException('Middleware not set up');
        }
    }
}
