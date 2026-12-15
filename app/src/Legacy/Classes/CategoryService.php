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

use Chevere\Standard\Errors;
use Chevereto\Exceptions\ServiceException;
use Exception;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;
use function Chevereto\Legacy\assertMaxCount;
use function Chevereto\Legacy\assertNotStopWords;
use function Chevereto\Legacy\rich_text_sanitize;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\nullify_string;

final class CategoryService
{
    public const CACHE_KEY = 'categories';

    public static function getAll(): array
    {
        $rows = [];
        $cached = Cache::instance()->get(self::CACHE_KEY);
        $cached = false;
        if ($cached !== false) {
            return $cached;
        }

        try {
            $table = DB::getTable('categories');
            $base_url = get_base_url();
            $public_url = get_public_url();
            $rows = DB::queryFetchAll(
                <<<SQL
                SELECT category_id,
                    category_id AS id,
                    category_name AS name,
                    category_url_key AS url_key,
                    category_description AS description,
                    CONCAT('{$base_url}', 'category/', category_url_key) AS url,
                    CONCAT('{$public_url}', 'category/', category_url_key) AS public_url
                FROM {$table}
                ORDER BY category_name ASC;
                SQL,
                PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC
            );
        } catch (Throwable) {
        }

        Cache::instance()->set(self::CACHE_KEY, $rows, 3600);

        return $rows;
    }

    public static function getById(int $id): array
    {
        return self::getAll()[$id]
            ?? throw new ServiceException(code: 404);
    }

    public static function insert(string $name, string $url_key, ?string $description = null): array
    {
        $description = rich_text_sanitize($description);
        nullify_string($description);
        $errors = new Errors();
        foreach (['name', 'url_key', 'description'] as $key) {
            $value = ${$key};
            if ($value === null) {
                continue;
            }

            try {
                assertNotStopWords($value);
                if ($key === 'url_key') {
                    Category::assertUrlKey($value);
                }
            } catch (Throwable $e) {
                $errors->with("/{$key}", $e);
            }
        }
        if (count($errors) > 0) {
            throw new ServiceException(
                code: 422,
                errors: $errors
            );
        }
        assertMaxCount('categories');

        try {
            $insert = DB::insert('categories', [
                'name' => $name,
                'url_key' => $url_key,
                'description' => $description,
            ]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) {
                throw new ServiceException(
                    code: 409,
                    previous: $e,
                    errors: $errors->with('/url_key', 'Category URL key already being used.')
                );
            }

            throw $e;
        }
        self::cacheDelete();

        return [
            'id' => $insert,
            'name' => $name,
            'url_key' => $url_key,
            'description' => $description,
        ];
    }

    public static function delete(int $id): void
    {
        $delete = DB::delete(
            'categories',
            [
                'id' => $id,
            ]
        );
        if (! $delete) {
            throw new RuntimeException(code: 404);
        }
        DB::update('images', [
            'category_id' => null,
        ], [
            'category_id' => $id,
        ]);
        self::cacheDelete();
    }

    public static function update(int $id, array $editing = []): int
    {
        $errors = new Errors();
        if (array_key_exists('description', $editing)) {
            $editing['description'] = rich_text_sanitize($editing['description']);
        }
        nullify_string($editing['description']);
        foreach ($editing as $key => $value) {
            if ($value === null) {
                continue;
            }

            try {
                assertNotStopWords($value);
                if ($key === 'url_key') {
                    Category::assertUrlKey($value);
                }
            } catch (Throwable $e) {
                $errors->with("/{$key}", $e);
            }
        }
        if (count($errors) > 0) {
            throw new ServiceException(
                code: 422,
                errors: $errors
            );
        }

        try {
            $update = DB::update(
                'categories',
                $editing,
                [
                    'id' => $id,
                ]
            );
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) {
                throw new ServiceException(
                    code: 409,
                    previous: $e,
                    errors: $errors->with('/url_key', 'Category URL key already being used.')
                );
            }

            throw $e;
        }
        if ($update === false) {
            throw new Exception('Failed to edit', 400);
        }
        self::cacheDelete();

        return $update;
    }

    public static function cacheDelete(): void
    {
        Cache::instance()->delete(self::CACHE_KEY);
    }
}
