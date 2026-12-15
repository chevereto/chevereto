<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Dispatcher;

use Chevere\Container\Container;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Exceptions\MethodNotAllowedException;
use Chevere\Http\Interfaces\StatusCodesInterface;
use Chevere\Parameter\Interfaces\TypeInterface;
use Chevere\Parameter\Type;
use Chevere\Router\Exceptions\NotFoundException;
use Chevere\Router\Interfaces\RouterInterface;
use Chevere\Standard\Errors;
use Chevere\Standard\Interfaces\ExceptionInterface;
use Chevereto\Http\ErrorSurface;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use function Chevere\Parameter\getType;
use function Chevere\xrDebug\PHP\throwableHandler;
use function Chevereto\Legacy\json;

class HttpDispatcher
{
    public function __construct(
        private RouterInterface $router,
        private Container $container,
        private Psr17Factory $psr17Factory = new Psr17Factory(),
        /** @var array<string, string> regex pattern => replacement, applied to the request URI before routing */
        private array $rewrites = [],
    ) {
    }

    public function dispatch(
        array $server = [],
        array $env = [],
        array $cookies = [],
        array $query = [],
        array $files = [],
        array $data = [],
        ?StreamInterface $inputStream = null,
    ): void {
        $method = $server['REQUEST_METHOD']
            ?? throw new RuntimeException('Cannot determine request method.');
        $scheme = $server['REQUEST_SCHEME']
            ?? throw new RuntimeException('Cannot determine request scheme.');
        $host = $env['CHEVERETO_HOSTNAME']
            ?? throw new RuntimeException('Cannot determine request host.');
        $uri = $server['REQUEST_URI']
            ?? '/';
        foreach ($this->rewrites as $pattern => $replacement) {
            $uri = preg_replace($pattern, $replacement, $uri, 1)
                ?? throw new RuntimeException('Invalid rewrite pattern: ' . $pattern);
        }
        foreach ($files as &$file) {
            $file = $this->psr17Factory->createUploadedFile(
                stream: $this->psr17Factory->createStreamFromFile($file['tmp_name']),
                size: $file['size'],
                error: $file['error'],
                clientFilename: $file['name'],
                clientMediaType: $file['type'],
            );
        }
        $serverRequest = $this->psr17Factory
            ->createServerRequest(
                method: $method,
                uri: $scheme . '://' . $host . $uri,
                serverParams: $server,
            )
            ->withCookieParams(
                cookies: $cookies
            )
            ->withQueryParams(
                query: $query
            )
            ->withUploadedFiles(
                uploadedFiles: $files
            )
            ->withParsedBody(
                data: $data
            )
            ->withBody(
                body: $inputStream
            );
        $headers = array_change_key_case(getallheaders(), CASE_LOWER);
        $headers['host'] = $host;
        foreach ($headers as $name => $value) {
            $serverRequest = $serverRequest->withHeader($name, $value);
        }

        try {
            $routed = $this->router->getRouted($serverRequest, $this->psr17Factory, container: $this->container);
        } catch (NotFoundException|MethodNotAllowedException $e) {
            http_response_code($e->getCode());
            header('Content-Type: application/json');
            echo json_encode(
                [
                    'code' => $e->getCode(),
                    'title' => StatusCodesInterface::CODES[$e->getCode()]
                        ?? StatusCodesInterface::CODES[500],
                    'detail' => $e->getMessage(),
                ],
                JSON_PRETTY_PRINT
            );
            exit();
        }
        $response = $routed->response();
        $throwable = $routed->throwable();
        if ($throwable !== null
            && ! ($throwable instanceof ControllerException)
        ) {
            throwableHandler($throwable);
            // TODO: Cloud doesn't have this nice "automatic controller" exception thing...
            $errorSurface = new ErrorSurface($throwable);
            $throwable = new ControllerException(
                ...$errorSurface,
                controller: $routed->bind()->controllerName()->__toString(),
                errors: $throwable instanceof ExceptionInterface
                    ? $throwable->errors()
                    : new Errors(),
            );
            $response = $response->withStatus($errorSurface->code);
        }
        $returnType = new Type(getType($routed->return()));
        $statusCode = $response->getStatusCode();
        // $controllerName = $routed->bind()->controllerName();
        if ($response->hasHeader('Location')) {
            (new SapiEmitter())->emit($response);
            exit();
        }
        $context = [];
        $errors = [];
        // $view = $routed->bind()->view();
        if ($throwable !== null) {
            /** @var ControllerException $throwable */
            $errorMessage = $throwable->getMessage();
            $errorCode = $throwable->getCode();
            $errors = [...$throwable->errors()];
        } elseif ($statusCode >= 400 && $statusCode < 500) { // Middleware short-circuit
            $error = $response->getHeaderLine('X-Error');
            $errorCode = (int) $response->getHeaderLine('X-Code');
            $errorMessage = $response->getHeaderLine('X-Message');
            if ($error !== '' && $response->getHeaderLine('X-Error') === '') {
                $response = $response
                    ->withHeader('X-Error', $error);
            }
        }

        if (isset($errorMessage, $errorCode)) {
            if ($errorMessage === '') {
                $errorMessage = StatusCodesInterface::CODES[$statusCode]
                    ?? StatusCodesInterface::CODES[500];
            }
            $context['error'] = [
                'status' => $statusCode,
                // 'code' => $errorCode ?: 0,
                'title' => $errorMessage,
            ];
            if ($errors !== []) {
                $context['error']['errors'] = $errors;
            }
        }
        $content = '';
        if ($routed->bind()->view() === ''
            || $response->getBody()->getSize() > 0
        ) {
            $content = $response->getBody()->getContents();
            if ($content === '' && isset($errorMessage)) {
                $output = $context['error'];
                $content = json($output);
            }
            $isJsonResponse = $response->getHeaderLine('Content-Type') === 'application/json';
            $content = match (true) {
                $content !== '' => $content,
                $returnType->primitive() === TypeInterface::NULL => $isJsonResponse
                    ? null
                    : '',
                $returnType->isScalar() => $routed->return(),
                $returnType->primitive() !== TypeInterface::RESOURCE => $isJsonResponse
                    ? $routed->return()
                    : var_export($routed->return(), true),
                default => $content,
            };
            if ($isJsonResponse) {
                $content = json($content);
            }
        }
        $response = $response->withBody(
            $this->psr17Factory->createStream($content)
        );
        if (! $response->hasHeader('Content-Type')
            && isset($content[0])
            && (
                ($content[0] === '{' && $content[-1] === '}') ||
                ($content[0] === '[' && $content[-1] === ']')
            )
        ) {
            $response = $response->withHeader('Content-Type', 'application/json');
        }
        (new SapiEmitter())->emit($response);
    }
}
