<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Translations;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Request;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Legacy\Classes\L10n;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
    new Header('Cache-Control', 'public, max-age=86400'),
)]
#[Description('Get the translation strings for a locale.')]
class TranslationGet extends Controller
{
    public function __invoke(string $locale): string
    {
        return json_encode(
            (new L10n($locale))::translator()->toArray(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}
