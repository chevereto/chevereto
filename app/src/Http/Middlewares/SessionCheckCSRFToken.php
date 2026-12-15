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
use Chevere\Http\Status;
use Chevereto\Legacy\G\Handler;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[Response(
    new Status(403)
)]
final class SessionCheckCSRFToken implements MiddlewareInterface
{
    public const ERROR_TOKEN = 'invalid.CSRFToken';

    public const METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private Psr17Factory $psr17Factory,
        private bool $isRequiredCSRF
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        if (! $this->isRequiredCSRF
            || ! in_array($request->getMethod(), static::METHODS)) {
            return $handler->handle($request);
        }
        $userToken = $request->getHeaderLine('X-CSRF-Token');
        if ($userToken === '') {
            $userToken = ((array) $request->getParsedBody())['csrf_token'] ?? '';
        }
        if (! Handler::checkCSRFToken($userToken)) {
            return $this->psr17Factory
                ->createResponse(403)
                ->withHeader('X-Error', self::ERROR_TOKEN)
                ->withHeader('X-Message', 'Invalid CSRF auth token, reload the page and try again')
                ->withHeader('X-Action', 'Reload the page')
                ->withHeader('X-URL', '(reload)');
        }

        return $handler->handle($request);
    }
}
