<?php

declare(strict_types=1);

namespace GrommasDietz\Proofreader;

use Kirby\Blueprint\Blueprint;
use Kirby\Cms\App;
use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Toolkit\I18n;

/**
 * Walks through the content of a model along its blueprint, fixes
 * the texts and notes every correction as a suggestion for editors.
 *
 * @internal
 * @psalm-type Location = array{field:string, fieldLabel:string, path:string, pathLabel:string}
 */
final class Fields
{
    /**
     * How the values of field types are read. Configured
     * includes can also use the names of the formats.
     *
     * @var array<string, string>
     */
    private const FORMATS = [
        'text'      => 'plain',
        'textarea'  => 'plain',
        'writer'    => 'html',
        'list'      => 'html',
        'structure' => 'structure',
        'entries'   => 'entries',
        'blocks'    => 'blocks',
        'layout'    => 'layout',
    ];

    /** @var list<array<string, string>> */
    private array $suggestions = [];

    /**
     * @param list<string> $rules
     */
    public function __construct(
        private readonly array $rules,
        private readonly ?string $language
    ) {
    }

    /**
     * @return list<array<string, string>>
     */
    public function suggestions(): array
    {
        return $this->suggestions;
    }

    /**
     * Fixes the content of a model. Fields without a definition
     * stay as they are unless they are included by name.
     *
     * @param  array<array-key, mixed> $content
     * @param  array<array-key, mixed> $definitions
     * @param  list<string>|null       $only
     * @return array<array-key, mixed>
     */
    public function content(array $content, array $definitions, ?array $only = null): array
    {
        $definitions = self::definitions($definitions);
        $definitions['title'] ??= ['label' => I18n::translate('title', 'Title'), 'type' => 'text'];
        $selected = $content;

        if ($only !== null) {
            $only = array_map(self::key(...), $only);
            $selected = array_filter(
                $content,
                static fn (int|string $name): bool => in_array(self::key((string) $name), $only, true),
                ARRAY_FILTER_USE_KEY
            );
        }

        return array_replace($content, $this->values($selected, $definitions));
    }

    /**
     * @template TKey of array-key
     * @param  array<TKey, mixed>      $rows
     * @param  array<array-key, mixed> $definitions
     * @param  Location|null           $at
     * @return array<TKey, mixed>
     */
    public function rows(array $rows, array $definitions, ?array $at = null): array
    {
        $definitions = self::definitions($definitions);

        foreach (array_keys($rows) as $index => $key) {
            if ($definitions !== [] && is_array($rows[$key])) {
                $rows[$key] = $this->values(
                    $rows[$key],
                    $definitions,
                    self::locate($at, (string) $index, 'Row ' . ($index + 1))
                );
            }
        }

        return $rows;
    }

    /**
     * @template TKey of array-key
     * @param  array<TKey, mixed>      $blocks
     * @param  array<array-key, mixed> $fieldsets
     * @param  Location|null           $at
     * @return array<TKey, mixed>
     */
    public function blocks(array $blocks, array $fieldsets, ?array $at = null): array
    {
        foreach (array_keys($blocks) as $index => $key) {
            $block = $blocks[$key];

            if (is_array($block) === false || is_array($block['content'] ?? null) === false) {
                continue;
            }

            $type     = (string) ($block['type'] ?? '');
            $fieldset = self::fieldset($fieldsets, $type);
            $label    = self::label($fieldset['name'] ?? $fieldset['label'] ?? null, $type);

            $block['content'] = $this->values(
                $block['content'],
                self::fieldsetFields($fieldset),
                self::locate($at, $index . '.content', $label . ' ' . ($index + 1))
            );
            $blocks[$key] = $block;
        }

        return $blocks;
    }

    /**
     * @param  array<array-key, mixed> $layout
     * @param  array<array-key, mixed> $fieldsets
     * @param  Location                $at
     * @return array<array-key, mixed>
     */
    private function layout(array $layout, array $fieldsets, array $at): array
    {
        foreach (array_keys($layout) as $rowIndex => $rowKey) {
            $row = $layout[$rowKey];

            if (is_array($row) === false || is_array($row['columns'] ?? null) === false) {
                continue;
            }

            foreach (array_keys($row['columns']) as $columnIndex => $columnKey) {
                $column = $row['columns'][$columnKey];

                if (is_array($column) && is_array($column['blocks'] ?? null)) {
                    $column['blocks'] = $this->blocks($column['blocks'], $fieldsets, self::locate(
                        $at,
                        $rowIndex . '.columns.' . $columnIndex . '.blocks',
                        'Layout ' . ($rowIndex + 1) . '.' . ($columnIndex + 1)
                    ));
                    $row['columns'][$columnKey] = $column;
                }
            }

            $layout[$rowKey] = $row;
        }

        return $layout;
    }

    /**
     * @param  array<array-key, mixed> $entries
     * @param  Location                $at
     * @return array<array-key, mixed>
     */
    private function entries(array $entries, mixed $definition, array $at): array
    {
        if (is_array($definition) === false) {
            $definition = ['type' => is_string($definition) ? $definition : 'text'];
        }

        $format = self::format('entry', $definition);

        foreach (array_keys($entries) as $index => $key) {
            if ($format !== null) {
                $entries[$key] = $this->value(
                    $entries[$key],
                    $format,
                    $definition,
                    self::locate($at, (string) $index, 'Entry ' . ($index + 1))
                );
            }
        }

        return $entries;
    }

    /**
     * @template TKey of array-key
     * @param  array<TKey, mixed>                  $values
     * @param  array<string, array<string, mixed>> $definitions
     * @param  Location|null                       $at
     * @return array<TKey, mixed>
     */
    private function values(array $values, array $definitions, ?array $at = null): array
    {
        foreach ($values as $key => $value) {
            $name       = (string) $key;
            $definition = $definitions[self::key($name)] ?? [];
            $format     = self::format($name, $definition);

            if ($format !== null) {
                $label = self::label($definition['label'] ?? $definition['name'] ?? null, $name);
                $values[$key] = $this->value($value, $format, $definition, self::locate($at, $name, $label));
            }
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $definition
     * @param Location             $at
     */
    private function value(mixed $value, string $format, array $definition, array $at): mixed
    {
        if ($format === 'plain' || $format === 'html') {
            return is_string($value) ? $this->text($value, $format, $at) : $value;
        }

        $decoded = is_string($value) ? self::decode($value, $format) : $value;

        if (is_array($decoded) === false) {
            return $value;
        }

        $fixed = match ($format) {
            'structure' => $this->rows($decoded, $definition['fields'] ?? [], $at),
            'entries'   => $this->entries($decoded, $definition['field'] ?? 'text', $at),
            'blocks'    => $this->blocks($decoded, $definition['fieldsets'] ?? [], $at),
            default     => $this->layout($decoded, $definition['fieldsets'] ?? [], $at),
        };

        return match (true) {
            // encoding it again could change more than the texts
            $fixed === $decoded         => $value,
            is_string($value) === false => $fixed,
            $format === 'structure',
            $format === 'entries'       => Yaml::encode($fixed),
            default                     => Json::encode($fixed),
        };
    }

    /**
     * Applies one rule after the other to show what each of them does
     *
     * @param Location $at
     */
    private function text(string $text, string $format, array $at): string
    {
        foreach ($this->rules as $rule) {
            $fixed = $format === 'html'
                ? Proofreader::fixHtml($text, [$rule], $this->language)
                : Proofreader::fix($text, [$rule], $this->language);

            if ($fixed !== $text) {
                $this->suggestions[] = [
                    'id'            => sha1($at['path'] . '|' . $rule . '|' . $text . '|' . $fixed),
                    'rule'          => $rule,
                    ...$at,
                    'format'        => $format,
                    'previewBefore' => self::preview($text, $format),
                    'previewAfter'  => self::preview($fixed, $format),
                ];
                $text = $fixed;
            }
        }

        return $text;
    }

    private static function decode(string $value, string $format): mixed
    {
        return match ($format) {
            'structure' => Yaml::decode($value),
            'entries'   => preg_match('/^\s*-\s/m', $value) === 1 ? Yaml::decode($value) : null,
            default     => json_decode($value, associative: true),
        };
    }

    /**
     * @param  Location|null $parent
     * @return Location
     */
    private static function locate(?array $parent, string $path, string $label): array
    {
        return [
            'field'      => $parent['field'] ?? $path,
            'fieldLabel' => $parent['fieldLabel'] ?? $label,
            'path'       => $parent === null ? $path : $parent['path'] . '.' . $path,
            'pathLabel'  => $parent === null ? $label : $parent['pathLabel'] . ' -> ' . $label,
        ];
    }

    /**
     * How to read the value of a field, `null` for fields without texts
     *
     * @param array<string, mixed> $definition
     */
    private static function format(string $name, array $definition): ?string
    {
        $type    = is_string($definition['type'] ?? null) ? $definition['type'] : '';
        $default = self::FORMATS[strtolower($type)] ?? null;
        $config  = Proofreader::option('fields', []);

        foreach (self::configured($config['exclude'] ?? null, $name, $type) as $setting) {
            if ($setting !== false) {
                return null;
            }
        }

        foreach (self::configured($config['include'] ?? null, $name, $type) as $setting) {
            $format = match (true) {
                $setting === true    => $default ?? 'plain',
                is_string($setting)  => self::FORMATS[strtolower($setting)]
                    ?? (in_array(strtolower($setting), ['plain', 'html'], true) ? strtolower($setting) : null),
                default              => null,
            };

            if ($format !== null) {
                return $format;
            }
        }

        return $default;
    }

    /**
     * The settings for the name and the type of a field. Lists
     * hold names or map them to a setting.
     *
     * @return list<mixed>
     */
    private static function configured(mixed $config, string $name, string $type): array
    {
        $settings = [];

        foreach (['names' => $name, 'types' => $type] as $list => $needle) {
            $entries = is_array($config) ? $config[$list] ?? null : null;

            foreach (is_array($entries) ? $entries : [] as $key => $setting) {
                [$entry, $setting] = is_int($key) ? [$setting, true] : [$key, $setting];

                if ($needle !== '' && is_string($entry) && self::key($entry) === self::key($needle)) {
                    $settings[] = $setting;
                    break;
                }
            }
        }

        return $settings;
    }

    /**
     * @param  array<array-key, mixed> $fieldsets
     * @return array<string, mixed>
     */
    private static function fieldset(array $fieldsets, string $type): array
    {
        $fieldset = $fieldsets[$type] ?? null;

        if ($fieldset === null && in_array($type, $fieldsets, true)) {
            $fieldset = 'blocks/' . $type;
        }

        return self::definition($fieldset) ?? [];
    }

    /**
     * @param  array<string, mixed> $fieldset
     * @return array<string, array<string, mixed>>
     */
    private static function fieldsetFields(array $fieldset): array
    {
        $fields = $fieldset['fields'] ?? [];

        if ($fields === []) {
            $fields = array_merge(...array_values(array_map(
                static fn (array $tab): array => $tab['fields'] ?? [],
                $fieldset['tabs'] ?? []
            )));
        }

        return self::definitions($fields);
    }

    /**
     * @param  array<array-key, mixed> $fields
     * @return array<string, array<string, mixed>>
     */
    private static function definitions(array $fields): array
    {
        $definitions = [];

        foreach ($fields as $name => $definition) {
            $definition = self::definition($definition);

            if ($definition !== null) {
                $definitions[self::key((string) $name)] = $definition;
            }
        }

        return $definitions;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function definition(mixed $definition): ?array
    {
        if (is_string($definition)) {
            $definition = ['extends' => $definition];
        }

        if (is_array($definition) === false) {
            return null;
        }

        try {
            return isset($definition['extends']) ? Blueprint::extend($definition) : $definition;
        } catch (\Throwable) {
            return $definition;
        }
    }

    private static function key(string $name): string
    {
        return str_replace('-', '_', strtolower($name));
    }

    private static function label(mixed $label, string $name): string
    {
        $text = is_string($label) || is_array($label) ? I18n::translate($label, $label) : null;

        return is_string($text) && $text !== ''
            ? $text
            : ucfirst((string) preg_replace('/[-_]+/', ' ', $name));
    }

    private static function preview(string $text, string $format): string
    {
        if ($format !== 'html') {
            return $text;
        }

        $text = (string) preg_replace('/<br\s*\/?>/iu', "\n", $text);
        $text = (string) preg_replace('/<\/(?:p|div|li|h[1-6]|blockquote|ul|ol)>/iu', "$0\n", $text);
        $text = html_entity_decode(trim(strip_tags($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/[ \t]*\R[ \t]*/u', "\n", $text);

        return (string) preg_replace("/\n{3,}/u", "\n\n", $text);
    }
}
