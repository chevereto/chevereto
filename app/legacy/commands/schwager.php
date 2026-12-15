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

use Chevere\Router\Interfaces\RoutesInterface;
use Chevere\Schwager\DocumentSchema;
use Chevere\Schwager\SecuritySchemeSchema;
use Chevere\Schwager\Spec;
use Chevere\SchwagerHTML\Html;
use Chevereto\Http\Routes\Api;
use Chevereto\Http\Routes\TenantsApi\Config as TenantsApiConfig;
use Chevereto\Http\Routes\TenantsApi\Tenants as TenantsApiTenants;
use Symfony\Component\Yaml\Yaml;
use function Chevere\Message\message;
use function Chevere\Router\router;
use function Chevere\Router\routes;
use function Chevere\Standard\arrayFilterBoth;

$directory = dirname(__DIR__, 3);
if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
    throw new RuntimeException(sprintf('Unable to create directory %s', $directory));
}
/**
 * @param array<string, SecuritySchemeSchema> $securitySchemes
 * @return array<string> Generated file paths
 */
$generate = function (
    RoutesInterface $routes,
    DocumentSchema $document,
    string $basename,
    array $securitySchemes = [],
) use ($directory): array {
    $spec = new Spec(router($routes), $document);
    foreach ($securitySchemes as $id => $securityScheme) {
        $spec = $spec->withSecurityScheme($id, $securityScheme);
    }
    $array = arrayFilterBoth($spec->toArray(), function ($v, $k): bool {
        return match (true) {
            $v === null => false,
            $v === [] => false,
            $v === '' => false,
            $k === 'required' && $v === true => false,
            $k === 'regex' && $v === '^.*$' => false,
            $k === 'body' && $v === [
                'type' => 'mixed',
            ] => false,
            $k === 'files' && $v === [
                'type' => 'array#map',
            ] => false,
            default => true,
        };
    });
    $yamlPath = $directory . '/' . $basename . '.yaml';
    $htmlPath = $directory . '/' . $basename . '.html';
    file_put_contents($yamlPath, Yaml::dump(
        $array,
        inline: PHP_INT_MAX,
        indent: 2,
        flags: Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK
            | Yaml::DUMP_COMPACT_NESTED_MAPPING
            | Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE,
    ));
    $html = new Html($spec, $array, specUrl: $basename . '.yaml');
    file_put_contents($htmlPath, $html->__toString());

    return [$yamlPath, $htmlPath];
};
$paths = [
    ...$generate(
        Api::routes(),
        new DocumentSchema(
            api: 'chevereto-api',
            name: 'Chevereto API',
            version: APP_VERSION
        ),
        'api',
        [
            'apiKey' => new SecuritySchemeSchema(
                type: 'apiKey',
                description: 'User API key',
                name: 'X-API-Key',
                in: 'header',
            ),
        ],
    ),
    ...$generate(
        routes(
            TenantsApiTenants::routes(),
            TenantsApiConfig::routes(),
        ),
        new DocumentSchema(
            api: 'chevereto-tenants-api',
            name: 'Chevereto Tenants API',
            version: APP_VERSION
        ),
        'tenants-api',
        [
            'apiKey' => new SecuritySchemeSchema(
                type: 'apiKey',
                description: 'Tenants API key',
                name: 'X-API-Key',
                in: 'header',
            ),
            'signature' => new SecuritySchemeSchema(
                type: 'apiKey',
                description: 'Hex-encoded HMAC-SHA256 of the raw request body. See https://v5-docs.chevereto.com/api/tenants/signing',
                name: 'X-Signature',
                in: 'header',
            ),
        ],
    ),
];
echo (string) message('API documentation generated successfully:') . PHP_EOL;
foreach ($paths as $path) {
    echo '- ' . $path . PHP_EOL;
}
