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

use Exception;
use function Chevereto\Legacy\G\is_writable;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\unlinkIfExists;

class LocalStorage
{
    private string $path;

    private string $realPath;

    public function __construct(string $bucket)
    {
        $this->path = rtrim($bucket, '/') . '/';
        $this->realPath = realpath($this->path) . '/';
        if ($this->realPath === '/') {
            $this->realPath = $this->path;
        }
    }

    public function realPath(): string
    {
        return $this->realPath;
    }

    public function put(string $filename, string $source_file, string $path): void
    {
        $this->assertPath();
        $target_filename = $path . $filename;
        $target_filename = str_replace('/.\/', '/', $target_filename);
        if ($source_file == $target_filename) {
            return;
        }
        $uploaded = copy($source_file, $target_filename);
        $errors = error_get_last();
        if ($uploaded == false) {
            throw new Exception(
                strtr("Can't move source file %source% to %destination%: %message%", [
                    '%source%' => $source_file,
                    '%destination%' => $target_filename,
                    '%message%' => 'Copy error ' . $errors['type'] . ' > ' . $errors['message'],
                ]),
                600
            );
        }
        chmod($target_filename, 0644);
        clearstatcache();
    }

    public function delete(string $filename): void
    {
        $filename = $this->getWorkingPath($filename);
        if (file_exists($filename) == false) {
            return;
        }
        if (unlinkIfExists($filename) == false) {
            throw new Exception(
                sprintf("Can't delete file `%s`", $filename),
                600
            );
        }
        clearstatcache();
    }

    public function deleteMultiple(array $filenames = []): array
    {
        $deleted = [];
        foreach ($filenames as $v) {
            try {
                $this->delete($v);
            } catch (Exception $e) {
                continue;
            }
            $deleted[] = $v;
        }

        return $deleted;
    }

    public function mkdirRecursive(string $dirname): void
    {
        $dirname = $this->getWorkingPath($dirname);
        if (is_dir($dirname)) {
            return;
        }
        $path_perms = fileperms($this->realPath);
        $old_umask = umask(0);
        $make_pathname = mkdir($dirname, $path_perms, true);
        chmod($dirname, $path_perms);
        umask($old_umask);
        if (! $make_pathname) {
            throw new Exception(
                sprintf('`%s` is not a dir', $dirname),
                630
            );
        }
    }

    protected function getWorkingPath(string $dirname): string
    {
        if (preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $dirname)) {
            throw new Exception(
                sprintf('Invalid path: `%s`', $dirname),
                600
            );
        }
        if (starts_with('/', $dirname) == false) { // relative thing
            return $this->realPath . $dirname;
        }

        return realpath($dirname);
    }

    private function assertPath(): void
    {
        if (is_writable($this->realPath) === false) {
            throw new Exception(
                sprintf('Path `%s` is not writable', $this->realPath),
                600
            );
        }
    }
}
