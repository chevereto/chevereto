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
use Chevereto\Http\Requester;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use function Chevereto\Legacy\decodeID;

#[Response(
    new Status(403)
)]
final class RequireNotSelf implements MiddlewareInterface
{
    use MiddlewareNameWithArgumentsTrait;

    public const ERROR = 'self.match';

    private string $variable;

    public function __construct(
        private Psr17Factory $psr17Factory,
        private Requester $requester
    ) {
    }

    public function setUp(
        string $variable
    ): void {
        $this->variable = $variable;
    }

    public static function with(
        string $variable
    ): MiddlewareNameInterface {
        return static::middlewareName(...get_defined_vars());
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $this->assertSetUp();
        $arguments = $request->getAttributes()['arguments'] ?? [];
        $argument = $arguments[$this->variable] ?? null;
        $decodedID = decodeID((string) $argument);
        if ($decodedID === $this->requester->id) {
            return $this->getResponse();
        }

        return $handler->handle($request);
    }

    private function getResponse(): ResponseInterface
    {
        return $this->psr17Factory
            ->createResponse(403)
            ->withAddedHeader('X-Error', self::ERROR)
            ->withAddedHeader('X-Message', "You can't perform this request on yourself.");
    }

    private function assertSetUp(): void
    {
        if (! isset($this->variable)) {
            throw new LogicException('Middleware not set up');
        }
    }
}
