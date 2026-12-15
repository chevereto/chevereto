<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\Classes;

use function Chevereto\Legacy\imageDecodeFirstFrame;
use function Chevereto\Legacy\imageManager;

class ImageConvert
{
    private string $out;

    public function __construct(
        array|string $source,
        string $to,
        string $destination,
        int $quality = 90
    ) {
        if (!in_array($to, ['jpg', 'jpeg', 'gif', 'png'])) {
            return;
        }
        $image = is_string($source)
            ? imageDecodeFirstFrame($source)
            : imageManager()->decode($source);
        $image
            ->encodeUsingFileExtension($to, quality: $quality)
            ->save($destination);
        $this->out = $destination;
    }

    public function out(): string
    {
        return $this->out;
    }
}
