<?php

use Kirby\Cms\App;
use Kirby\Filesystem\F;

F::loadClasses([
    'GrommasDietz\\Proofreader\\Fields' => 'lib/Fields.php',
    'GrommasDietz\\Proofreader\\Typography' => 'lib/Typography.php',
    'GrommasDietz\\Proofreader\\HtmlText' => 'lib/HtmlText.php',
    'GrommasDietz\\Proofreader\\Proofreader' => 'lib/Proofreader.php',
], __DIR__);

App::plugin('grommasdietz/proofreader', [
    'options' => [
        'button' => [
            'text' => false,
        ],
        // Controls the enabled rules and their execution order. String entries
        // use built-in rules; keyed arrays can disable, relabel or override.
        // Optional built-ins such as "dimensions" can be added here.
        'rules' => ['unicode', 'ellipsis', 'quotes', 'apostrophes', 'dashes', 'spaces'],
        // Controls additional or skipped field coverage by field name or type.
        // Excludes override default coverage and configured includes.
        'fields' => [
            'include' => [],
            'exclude' => [],
        ],
        // Protects matched spans from all rule processing. Built-in presets
        // are enabled by key with true; custom regex strings are accepted too.
        // Example: ['phone' => true, 'myCode' => '/\bSKU-\d+/u']
        'protect' => [],
    ],
    'areas' => [
        'proofreader' => [
            'buttons' => [
                'proofreader' => static fn (): array => [
                    'component' => 'k-proofreader-view-button',
                    'props'     => [
                        'showText' => option('grommasdietz.proofreader.button.text', false),
                    ],
                ],
            ],
        ],
    ],
    'api'          => [
        'routes' => require __DIR__ . '/config/routes.php',
    ],
    'translations' => require __DIR__ . '/config/translations.php',
    'commands'     => require __DIR__ . '/config/commands.php',
]);
