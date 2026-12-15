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

use Throwable;

/**
 * Builds the dashboard settings search index from the settings view templates.
 *
 * Each `<label>` in a settings view becomes a searchable field, described by the
 * `input-below` help text that follows it. Gettext calls (`_s()`, `_n()`) with
 * literal arguments are evaluated at build time, so the index is in the language
 * of the current request.
 */
final class SettingsSearch
{
    /**
     * Sections whose labels belong to sub-forms (not shown on the section page).
     */
    private const SECTION_ONLY = ['pages'];

    private const TEXT_MAX_LENGTH = 280;

    /**
     * Options too common to be useful in search, as source (untranslated) messages.
     */
    private const GENERIC_OPTIONS = ['Enabled', 'Disabled'];

    private const PHP_BLOCK_REGEX = '~<\?php(.*?)(?:\?>|$)~s';

    private const LABEL_REGEX = '~<label\b((?:<\?php.*?\?>|[^>])*)>(.*?)</label>~s';

    private const OPTION_REGEX = '~<option\b[^>]*>(.*?)</option>~s';

    private const INPUT_BELOW_REGEX = '~<div\b[^>]*\bclass="(input-below\b[^"]*)"[^>]*>(.*?)</div>~s';

    private const PLACEHOLDER_REGEX = '~%[a-z_]+%|%(?:\d+\$)?[sdu]|%[a-z](?![a-z])~i';

    private const IGNORE_TOKENS = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG];

    private const TERMINATORS = [',', ')', ']', ';', '.'];

    /**
     * @param array<string, array{label: string, icon: string, url: string, edition: ?string}> $sections Settings menu, keyed by section key
     * @param string $viewsDir Absolute path to the settings views directory (with trailing slash)
     * @param array<string, array<int, array{id: string, t: string, d: string, o?: string}>> $runtimeFields Fields only known at runtime, keyed by section key. A runtime field with the same title as a view field fills in that field's non-empty values instead of being added apart.
     *
     * @return array{sections: array<string, array{label: string, icon: string, url: string, edition: ?string}>, fields: array<int, array{s: string, id: string, t: string, d: string, o?: string}>}
     */
    public static function index(array $sections, string $viewsDir, array $runtimeFields = []): array
    {
        $index = [
            'sections' => [],
            'fields' => [],
        ];
        foreach ($sections as $key => $section) {
            $index['sections'][$key] = [
                'label' => $section['label'],
                'icon' => $section['icon'],
                'url' => $section['url'],
                'edition' => $section['edition'],
            ];
            $runtime = $runtimeFields[$key] ?? [];
            $fields = in_array($key, self::SECTION_ONLY, true)
                ? []
                : self::viewFields($viewsDir . $key . '.php');
            foreach ($fields as &$field) {
                foreach ($runtime as $pos => $extra) {
                    if ($extra['t'] !== $field['t']) {
                        continue;
                    }
                    $field = array_merge(
                        $field,
                        array_filter($extra, fn (string $value) => $value !== '')
                    );
                    unset($runtime[$pos]);

                    break;
                }
            }
            unset($field);
            foreach ([...$runtime, ...$fields] as $field) {
                $index['fields'][] = [
                    's' => $key,
                ] + $field;
            }
        }

        return $index;
    }

    /**
     * @return array<int, array{id: string, t: string, d: string, o: string}>
     */
    public static function fields(string $source): array
    {
        preg_match_all(self::LABEL_REGEX, $source, $labels, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $fields = [];
        $seen = [];
        foreach ($labels as $pos => $label) {
            $title = self::labelText($label[2][0]);
            if ($title === '') {
                continue;
            }
            $start = $label[0][1] + strlen($label[0][0]);
            $end = $labels[$pos + 1][0][1] ?? strlen($source);
            $chunk = substr($source, $start, $end - $start);
            $id = self::fieldId($label[1][0], $chunk);
            $hash = $id . "\0" . $title;
            if (isset($seen[$hash])) {
                continue;
            }
            $seen[$hash] = true;
            $fields[] = [
                'id' => $id,
                't' => $title,
                'd' => self::description($chunk),
                'o' => self::options($chunk),
            ];
        }

        return $fields;
    }

    /**
     * @return array<int, array{id: string, t: string, d: string, o: string}>
     */
    private static function viewFields(string $file): array
    {
        if (! is_file($file)) {
            return [];
        }
        $source = file_get_contents($file);
        if ($source === false) {
            return [];
        }

        return self::fields($source);
    }

    /**
     * Text of the select options rendered after the label, from `get_select_options_html()`
     * and `<option>` markup. Generic (Enabled, Disabled) and numeric options are left out.
     */
    private static function options(string $chunk): string
    {
        $options = [];
        preg_match_all(self::PHP_BLOCK_REGEX, $chunk, $codes);
        foreach ($codes[1] as $code) {
            $tokens = self::tokens($code);
            $count = count($tokens);
            for ($pos = 0; $pos < $count; $pos++) {
                if (! self::isCall($tokens, $pos, 'get_select_options_html')) {
                    continue;
                }
                $pos += 2;
                $values = self::expression($tokens, $pos);
                if (! is_array($values)) {
                    continue;
                }
                foreach ($values as $value) {
                    if (is_string($value)) {
                        $options[] = self::squish(self::plain($value));
                    }
                }
            }
        }
        preg_match_all(self::OPTION_REGEX, $chunk, $tags);
        foreach ($tags[1] as $inner) {
            $options[] = self::labelText($inner);
        }
        $generic = array_map(fn (string $option) => _s($option), self::GENERIC_OPTIONS);
        $options = array_filter(
            array_unique($options),
            fn (string $option) => $option !== ''
                && ! is_numeric($option)
                && ! in_array($option, $generic, true)
        );

        return self::truncate(implode(' · ', $options));
    }

    private static function labelText(string $inner): string
    {
        $markup = preg_replace(self::PHP_BLOCK_REGEX, '', $inner) ?? '';
        if (preg_match('~[$%{}]|\'\s*\.~', strip_tags($markup)) === 1) {
            return '';
        }
        $text = preg_replace_callback(
            self::PHP_BLOCK_REGEX,
            fn (array $match) => ' ' . implode(' ', self::translations($match[1])) . ' ',
            $inner
        ) ?? '';
        $text = self::plain($text);
        $text = preg_replace('~\[\s*\]|\(\s*\)~', '', $text) ?? '';

        return self::squish($text);
    }

    /**
     * Prefers the id rendered after the label, as some labels point to the wrong field.
     */
    private static function fieldId(string $attributes, string $chunk): string
    {
        $for = preg_match('~\bfor="([\w\-\[\]]+)"~', $attributes, $match) === 1
            ? $match[1]
            : '';
        if ($for !== '' && str_contains($chunk, 'id="' . $for . '"')) {
            return $for;
        }
        if (preg_match('~\bid="([\w\-]+)"~', $chunk, $match) === 1) {
            return $match[1];
        }

        return $for;
    }

    private static function description(string $chunk): string
    {
        preg_match_all(self::INPUT_BELOW_REGEX, $chunk, $blocks, PREG_SET_ORDER);
        $texts = [];
        foreach ($blocks as $block) {
            if (str_contains($block[1], 'input-warning')) {
                continue;
            }
            preg_match_all(self::PHP_BLOCK_REGEX, $block[2], $codes);
            foreach ($codes[1] as $code) {
                foreach (self::translations($code) as $text) {
                    $texts[$text] = true;
                }
            }
        }

        return self::truncate(implode(' ', array_keys($texts)));
    }

    private static function truncate(string $text): string
    {
        if (mb_strlen($text) > self::TEXT_MAX_LENGTH) {
            $text = rtrim(mb_substr($text, 0, self::TEXT_MAX_LENGTH - 1)) . '…';
        }

        return $text;
    }

    /**
     * @return array<int, mixed> Tokens of `$code`, without whitespace and comments
     */
    private static function tokens(string $code): array
    {
        return array_values(array_filter(
            token_get_all('<?php ' . $code),
            fn ($token) => ! is_array($token) || ! in_array($token[0], self::IGNORE_TOKENS, true)
        ));
    }

    /**
     * @return array<string> Translated plain text of each top-level `_s()` call in `$code`
     */
    private static function translations(string $code): array
    {
        $tokens = self::tokens($code);
        $texts = [];
        $count = count($tokens);
        $pos = 0;
        while ($pos < $count) {
            if (! self::isCall($tokens, $pos, '_s')) {
                $pos++;

                continue;
            }
            $value = self::term($tokens, $pos);
            if (! is_string($value)) {
                continue;
            }
            $text = preg_replace(self::PLACEHOLDER_REGEX, '…', $value) ?? '';
            $text = self::squish(self::plain($text));
            if (trim($text, ' …') !== '') {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    /**
     * Evaluates a literal-only expression: strings, numbers, `_s()`, `_n()`,
     * arrays and concatenation. Anything else evaluates to null.
     *
     * @param array<int, mixed> $tokens
     * @return string|array<int|string, ?string>|null
     */
    private static function expression(array $tokens, int &$pos): string|array|null
    {
        $value = self::term($tokens, $pos);
        while (($tokens[$pos] ?? null) === '.') {
            $pos++;
            $next = self::term($tokens, $pos);
            $value = is_string($value) && is_string($next)
                ? $value . $next
                : null;
        }

        return $value;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return string|array<int|string, ?string>|null
     */
    private static function term(array $tokens, int &$pos): string|array|null
    {
        $token = $tokens[$pos] ?? null;
        if ($token === null) {
            return null;
        }
        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
            $pos++;

            return self::unquote($token[1]);
        }
        if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
            $pos++;

            return $token[1];
        }
        if (self::isCall($tokens, $pos, '_s')) {
            $pos += 2;
            $arguments = self::arguments($tokens, $pos, ')');

            return self::translate($arguments);
        }
        if (self::isCall($tokens, $pos, '_n')) {
            $pos += 2;
            $arguments = self::arguments($tokens, $pos, ')');
            [$singular, $plural, $number] = $arguments + [null, null, null];
            if (! is_string($singular) || ! is_string($plural) || ! is_numeric($number)) {
                return null;
            }

            return _n($singular, $plural, (int) $number);
        }
        if ($token === '[') {
            $pos++;

            return self::arrayLiteral($tokens, $pos, ']');
        }
        if (is_array($token) && $token[0] === T_ARRAY && ($tokens[$pos + 1] ?? null) === '(') {
            $pos += 2;

            return self::arrayLiteral($tokens, $pos, ')');
        }
        self::skipOperand($tokens, $pos);

        return null;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, string|array<int|string, ?string>|null>
     */
    private static function arguments(array $tokens, int &$pos, string $close): array
    {
        $arguments = [];
        while (isset($tokens[$pos]) && $tokens[$pos] !== $close) {
            $start = $pos;
            $arguments[] = self::expression($tokens, $pos);
            if (($tokens[$pos] ?? null) === ',') {
                $pos++;
            } elseif ($pos === $start) {
                $pos++;
            }
        }
        $pos++;

        return $arguments;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int|string, ?string>
     */
    private static function arrayLiteral(array $tokens, int &$pos, string $close): array
    {
        $array = [];
        while (isset($tokens[$pos]) && $tokens[$pos] !== $close) {
            $start = $pos;
            $key = self::expression($tokens, $pos);
            $value = $key;
            if (is_array($tokens[$pos] ?? null) && $tokens[$pos][0] === T_DOUBLE_ARROW) {
                $pos++;
                $value = self::expression($tokens, $pos);
                if (is_string($key)) {
                    $array[$key] = is_string($value) ? $value : null;
                }
            } else {
                $array[] = is_string($value) ? $value : null;
            }
            if (($tokens[$pos] ?? null) === ',') {
                $pos++;
            } elseif ($pos === $start) {
                $pos++;
            }
        }
        $pos++;

        return $array;
    }

    /**
     * @param array<int, string|array<int|string, ?string>|null> $arguments
     */
    private static function translate(array $arguments): ?string
    {
        $message = $arguments[0] ?? null;
        if (! is_string($message)) {
            return null;
        }
        $args = $arguments[1] ?? null;
        if (is_array($args)) {
            $args = array_map(fn ($value) => $value ?? '…', $args);
        }

        try {
            return array_key_exists(1, $arguments) && $args !== null
                ? _s($message, $args)
                : _s($message);
        } catch (Throwable) {
            return _s($message);
        }
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private static function isCall(array $tokens, int $pos, string $function): bool
    {
        $token = $tokens[$pos] ?? null;

        return is_array($token)
            && $token[0] === T_STRING
            && $token[1] === $function
            && ($tokens[$pos + 1] ?? null) === '(';
    }

    /**
     * Skips an operand that can't be evaluated, such as a variable or a function call.
     *
     * @param array<int, mixed> $tokens
     */
    private static function skipOperand(array $tokens, int &$pos): void
    {
        $depth = 0;
        $start = $pos;
        while (isset($tokens[$pos])) {
            $token = $tokens[$pos];
            if ($depth === 0 && (in_array($token, self::TERMINATORS, true)
                || (is_array($token) && $token[0] === T_DOUBLE_ARROW))) {
                break;
            }
            if ($token === '(' || $token === '[') {
                $depth++;
            } elseif ($token === ')' || $token === ']') {
                $depth--;
            }
            $pos++;
        }
        if ($pos === $start) {
            $pos++;
        }
    }

    private static function unquote(string $literal): string
    {
        $quote = $literal[0];
        $body = substr($literal, 1, -1);

        return $quote === "'"
            ? strtr($body, [
                "\\'" => "'",
                '\\\\' => '\\',
            ])
            : stripcslashes($body);
    }

    private static function plain(string $text): string
    {
        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function squish(string $text): string
    {
        return trim(preg_replace('~\s+~u', ' ', $text) ?? '');
    }
}
