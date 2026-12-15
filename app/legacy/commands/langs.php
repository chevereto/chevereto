<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevere\Filesystem\Exceptions\FileNotExistsException;
use Chevere\Translate\TranslatorBuilder;
use Chevere\Writer\StreamWriter;
use Chevereto\Legacy\Classes\L10n;
use function Chevere\Filesystem\directoryForPath;
use function Chevere\Writer\streamFor;
use function Chevereto\Legacy\get_available_languages;

$writer = new StreamWriter(streamFor('php://stdout', 'w'));
$writer->write(
    <<<PLAIN
    Cache languages
    ---

    PLAIN
);
new L10n('en', false);
L10n::cacheFilesystemLocales();
$languagesAvailableFilepath = L10n::LOCALES_AVAILABLE_FILEPATH;
$languages = array_keys(get_available_languages());
$cacheDirectory = directoryForPath(L10n::PATH_CACHE);
$cacheDirectory->createIfNotExists();
$cacheOverridesDirectory = directoryForPath(L10n::PATH_CACHE_OVERRIDES);
$cacheOverridesDirectory->createIfNotExists();
$languagesDirectory = directoryForPath(PATH_APP_LANGUAGES);
$languagesOverridesDirectory = $languagesDirectory->getChild('overrides/');
$languagesOverridesDirectory->createIfNotExists();
$builder = new TranslatorBuilder(
    $languagesDirectory,
    $cacheDirectory,
    writer: $writer
);
$builderOverrides = new TranslatorBuilder(
    $languagesOverridesDirectory,
    $cacheOverridesDirectory,
    writer: $writer
);
foreach ($languages as $lang) {
    $builder->withBuild($lang);

    try {
        $builderOverrides->withBuild($lang);
    } catch (FileNotExistsException) {
    }
}
$writer->write(
    <<<PLAIN
    ---
    {$languagesAvailableFilepath}
    [OK] Languages cached

    PLAIN
);
