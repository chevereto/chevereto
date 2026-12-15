<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevere\ThrowableHandler\Documents\HtmlDocument;
use Chevere\ThrowableHandler\Documents\PlainDocument;
use Chevere\ThrowableHandler\ThrowableHandler;
use Chevere\VarDump\Formats\HtmlFormat;
use Chevere\VarDump\Formats\PlainFormat;
use Chevere\VarDump\Interfaces\FormatInterface;
use Chevere\VarDump\Outputs\HtmlOutput;
use Chevere\VarDump\Outputs\PlainOutput;
use Chevere\VarDump\VarDump;
use Chevereto\Config\Config;
use function Chevere\ThrowableHandler\throwableHandler;
use function Chevere\Writer\writers;
use function Chevere\xrDebug\PHP\throwableHandler as XrDebugThrowableHandler;
use function Chevereto\Legacy\isDebug;
use function Chevereto\Vars\files;
use function Chevereto\Vars\get;
use function Chevereto\Vars\post;
use function Chevereto\Vars\server;

class HeadlessHtmlOutput extends HtmlOutput
{
    public function prepare(): void
    {
        $this->writer()->write(
            '<style>' . preg_replace('/\s+/', ' ', self::CSS) . '</style>'
        );
        $this->writer()->write(
            '<pre class="chv-dump">'
        );
    }

    public function writeCallerFile(FormatInterface $format): void
    {
        //
    }
}

class HeadlessPlainOutput extends PlainOutput
{
    public function prepare(): void
    {
    }

    public function finalize(): void
    {
    }

    public function writeCallerFile(FormatInterface $format): void
    {
    }
}

set_error_handler(ThrowableHandler::ERROR_AS_EXCEPTION); // @phpstan-ignore-line
register_shutdown_function(ThrowableHandler::SHUTDOWN_ERROR_AS_EXCEPTION);
set_exception_handler(function (Throwable $throwable) {
    $extra = '';
    $publicHandler = throwableHandler($throwable);
    $namespace = getenv('CHEVERETO_TENANT_HANDLE') ?: false;
    if ($namespace) {
        $publicHandler = $publicHandler
            ->withId($namespace . $publicHandler->id());
    }
    if (PHP_SAPI === 'cli') {
        $parameters = [];
    } else {
        if (! headers_sent()) {
            http_response_code(500);
        }

        try {
            $debugLevel = Config::system()->debugLevel();
        } catch (Throwable) {
            $envDebugLevel = getenv('CHEVERETO_DEBUG_LEVEL');
            $debugLevel = $envDebugLevel === false
                ? 1
                : (int) $envDebugLevel;
        }
        $internalHandler = $publicHandler->withIsDebug(true);
        $doDebug = in_array($debugLevel, [2, 3], true) || isDebug();
        if ($doDebug === false) {
            $incidentId = $publicHandler->id();
            $providerName = getenv('CHEVERETO_PROVIDER_NAME');
            $providerUrl = getenv('CHEVERETO_PROVIDER_URL');
            if (getenv('CHEVERETO_CONTEXT') === 'saas') {
                $title = 'Service temporarily unavailable';
                $message = "We're already on it! Our team has been automatically notified and is working to resolve this issue.";
                $ownerGuide = strtr(
                    <<<HTML
                    <p>Our team is already investigating this incident. For immediate assistance, contact %providerLink% support with incident ID %id%.</p>
                    HTML,
                    [
                        '%providerLink%' => <<<HTML
                        <a href="{$providerUrl}" target="_blank">{$providerName}</a>
                        HTML,
                        '%id%' => $incidentId,
                    ]
                );
            } else {
                $title = 'Something went wrong';
                $message = 'Please try again later. If the error persists you may need to contact the website owner.';
                $ownerGuide = <<<HTML
                <p>This error has been logged with ID {$incidentId}. To diagnose the issue:</p>
                <ol>
                    <li>Check your server error logs for this ID</li>
                    <li>Review the <a href="https://v5-docs.chevereto.com/developer/how-to/debug" target="_blank">debugging guide</a> in the documentation</li>
                    <li>Need help? Check our <a href="https://chevereto.com/support" target="_blank">support</a> alternatives</li>
                </ol>
                HTML;
            }
            $publicHandler = $publicHandler
                ->withTitle($title)
                ->withIsDebug($doDebug)
                ->withMessage($message)
                ->withPutExtra(
                    'What happened?',
                    <<<HTML
                    <p>A technical error has occurred. The incident has been logged for investigation.</p>
                    HTML
                )
                ->withPutExtra(
                    'Are you the owner of this website?',
                    <<<HTML
                    {$ownerGuide}
                    <style>.administrator-guide ul{margin:0;padding-left:1.5em}</style>
                    HTML
                );
        }
        $method = server()['REQUEST_METHOD'] ?? '';
        $uri = server()['REQUEST_URI'] ?? '';
        $uri = strtok($uri, '?');
        $internalHandler = $internalHandler->withPutExtra('URI', $uri);
        $internalHandler = $internalHandler->withPutExtra('Method', $method);
        $extra .= xrDebugExtraSection('URI', $uri);
        $extra .= xrDebugExtraSection('Method', $method);
        $logHandler = $internalHandler;
        $parameters = [
            'POST' => post(),
            'GET' => get(),
            'FILES' => files(),
        ];
        $parameters = array_filter($parameters, fn ($value) => $value !== []);
        if ($parameters !== []) {
            $parametersHtml = (new VarDump(
                new HtmlFormat(),
                new HeadlessHtmlOutput()
            ))
                ->withVariables(...$parameters)
                ->export();
            $internalHandler = $internalHandler
                ->withPutExtra('Parameters', $parametersHtml);
            $extra .= xrDebugExtraSection('Parameters', $parametersHtml);
        }
        $docPublic = new HtmlDocument(
            $doDebug ? $internalHandler : $publicHandler
        );
        writers()->output()
            ->write($docPublic->__toString() . "\n");
    }
    $logHandler ??= $publicHandler;
    $logParameters = $parameters;
    if (($doDebug ?? false) === false) {
        unset($logParameters['POST']);
    }
    if ($logParameters !== []) {
        $parametersPlain = (new VarDump(
            new PlainFormat(),
            new HeadlessPlainOutput()
        ))
            ->withVariables(...$logParameters)
            ->export();
        $logHandler = $logHandler
            ->withPutExtra('Parameters', $parametersPlain);
        if (! isset($parametersHtml)) {
            $extra .= xrDebugExtraSection('Parameters', $parametersPlain);
        }
    }
    // TODO: Investigate why `docker log-error` doesn't show the log with the ID and extra sections. It shows generic handling.
    $docLogs = new PlainDocument($logHandler);
    $logMessage = '[' . $publicHandler->id() . '] '
        . $docLogs->__toString()
        . "\n\n";

    try {
        $errorLog = ini_get('error_log');
        $fp = fopen($errorLog, 'a');
        fwrite($fp, $logMessage);
        fclose($fp);
    } catch (Throwable) {
        if (PHP_SAPI === 'cli') {
            error_log($logMessage);
        } else {
            writers()->error()->write($logMessage);
        }
    }
    $extra .= <<<HTML
    <div class="throwable-message"><b>Incident {$publicHandler->id()}</b></div>
    <div class="throwable-message"><b>Backtrace</b></div>
    HTML;
    XrDebugThrowableHandler($throwable, $extra);
    exit(255);
});

function xrDebugExtraSection(string $title, string $contents)
{
    return <<<HTML
    <div class="throwable-message">
        <b>{$title}</b>
        <div>{$contents}</div>
    </div>
    HTML;
}
