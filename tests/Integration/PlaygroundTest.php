<?php

declare(strict_types=1);

namespace GrommasDietz\Proofreader\Tests\Integration;

use GrommasDietz\Proofreader\Tests\TestCase;
use Kirby\Exception\AuthException;
use Kirby\Exception\NotFoundException;
use Kirby\Exception\PermissionException;
use Kirby\Filesystem\Dir;
use Kirby\Http\Response;
use Kirby\Panel\Ui\Button\ViewButton;

final class PlaygroundTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootKirby()->impersonate('kirby');
    }

    public function testPluginRegistersWithKirby(): void
    {
        self::assertNotNull($this->kirby->plugin('grommasdietz/proofreader'));
    }

    public function testPanelViewButtonReceivesTheConfiguredLabelOption(): void
    {
        $this->bootKirby([
            'options' => ['grommasdietz.proofreader.button.text' => true],
        ])->impersonate('kirby');

        $button = ViewButton::factory(button: 'proofreader', view: 'page')?->render();

        self::assertSame('k-proofreader-view-button', $button['component'] ?? null);
        self::assertTrue($button['props']['showText'] ?? false);
    }

    public function testHomePageCanBeLoaded(): void
    {
        $page = $this->kirby->page('home');

        self::assertSame('home', $page?->id());
        self::assertSame('Home', $page?->title()->value());
    }

    public function testProofreaderRouteAppliesPageTitleViaTitleAction(): void
    {
        $page = $this->kirby->page('editorial-review');

        self::assertNotNull($page);
        self::assertSame('Editorial Review...', $page->title()->value());

        try {
            $response = $this->callProofreaderRoute(
                'kirby-proofreader/pages/editorial-review/optimize',
                [
                    'preview' => false,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['title'],
                ]
            );
            $data = $this->jsonResponse($response);
            $page = $this->kirby->page('editorial-review');
            $language = $this->kirby->language('en') ?? 'default';

            self::assertSame('ok', $data['status']);
            self::assertSame(['title'], $data['changedFields']);
            self::assertSame('Editorial Review…', $data['diffs']['title']['to']);
            self::assertSame('Editorial Review…', $page?->title()->value());
            self::assertFalse($page?->version('changes')->exists($language));
        } finally {
            $page = $this->kirby->page('editorial-review');
            $language = $this->kirby->language('en') ?? 'default';

            if ($page !== null && $page->title()->value() !== 'Editorial Review...') {
                $page = $page->changeTitle('Editorial Review...', 'en');
            }

            if ($page?->version('changes')->exists($language) === true) {
                $page->version('changes')->delete($language);
            }
        }
    }

    public function testProofreaderRouteLeavesTitlesLockedByTheBlueprintAlone(): void
    {
        $pageDir = dirname(__DIR__, 2) . '/playground/content/locked-title';
        $pageContent = $pageDir . '/locked-title.en.txt';

        if (is_dir($pageDir) === false) {
            mkdir($pageDir, 0777, true);
        }

        file_put_contents($pageContent, <<<TXT
Title: Locked title...

----

Subtitle: Open subtitle...
TXT);

        try {
            $this->bootKirby([
                'blueprints' => [
                    'pages/locked-title' => [
                        'title'   => 'Locked title',
                        'options' => ['changeTitle' => false],
                        'fields'  => ['subtitle' => ['type' => 'text']],
                    ],
                ],
            ]);

            $preview = $this->jsonResponse($this->callProofreaderRoute(
                'kirby-proofreader/pages/locked-title/optimize',
                ['preview' => true, 'rules' => ['ellipsis']],
                'admin@kirby-proofreader.test'
            ));

            self::assertSame(['subtitle'], array_column($preview['suggestions'], 'field'));
            self::assertSame(['subtitle'], $preview['changedFields']);

            // Without a field selection and with an explicitly requested title,
            // the remaining corrections still have to be saved.
            foreach ([null, ['title', 'subtitle']] as $fields) {
                $data = $this->jsonResponse($this->callProofreaderRoute(
                    'kirby-proofreader/pages/locked-title/optimize',
                    ['preview' => false, 'rules' => ['ellipsis'], 'fields' => $fields],
                    'admin@kirby-proofreader.test'
                ));
                $page = $this->kirby->page('locked-title');
                $language = $this->kirby->language('en') ?? 'default';
                $changes = $page?->version('changes');

                self::assertSame('ok', $data['status']);
                self::assertSame(['subtitle'], $data['changedFields']);
                self::assertSame('Locked title...', $page?->title()->value());
                self::assertSame('Locked title...', $changes?->content($language)->get('title')->value());
                self::assertSame('Open subtitle…', $changes?->content($language)->get('subtitle')->value());

                $changes?->delete($language);
            }
        } finally {
            Dir::remove($pageDir);
        }
    }

    public function testProofreaderRouteSkipsTitlesTheUserMayNotChange(): void
    {
        $this->bootKirby([
            'roles' => [
                ['name' => 'admin'],
                [
                    'name'        => 'title-locked',
                    'permissions' => [
                        'pages' => ['changeTitle' => false],
                        'site'  => ['changeTitle' => false],
                    ],
                ],
            ],
            'users' => [
                ['email' => 'admin@kirby-proofreader.test', 'role' => 'admin'],
                ['email' => 'locked@kirby-proofreader.test', 'role' => 'title-locked'],
            ],
            'options' => [
                'grommasdietz.proofreader.rules' => [
                    'site-title' => [
                        'callback' => static fn (string $text): string => str_replace('Kirby Playground', 'Kirby test playground', $text),
                    ],
                ],
            ],
        ]);

        foreach ([
            'kirby-proofreader/pages/editorial-review/optimize' => 'ellipsis',
            'kirby-proofreader/site/optimize'                   => 'site-title',
        ] as $route => $rule) {
            $body = ['preview' => true, 'rules' => [$rule]];
            $allowed = $this->jsonResponse($this->callProofreaderRoute($route, $body, 'admin@kirby-proofreader.test'));
            $locked = $this->jsonResponse($this->callProofreaderRoute($route, $body, 'locked@kirby-proofreader.test'));

            self::assertContains('title', $allowed['changedFields'], $route);
            self::assertSame(
                array_values(array_diff($allowed['changedFields'], ['title'])),
                $locked['changedFields'],
                $route
            );
            self::assertNotContains('title', array_column($locked['suggestions'], 'field'), $route);
        }
    }

    public function testProofreaderRoutesRefuseModelsWithoutAccess(): void
    {
        $this->bootKirby([
            'roles' => [
                ['name' => 'admin'],
                [
                    'name'        => 'no-access',
                    'permissions' => [
                        'pages' => ['access' => false],
                        'site'  => ['access' => false],
                        'users' => ['access' => false],
                    ],
                ],
            ],
            'users' => [
                ['id' => 'test-admin', 'email' => 'admin@kirby-proofreader.test', 'role' => 'admin'],
                ['email' => 'no-access@kirby-proofreader.test', 'role' => 'no-access'],
            ],
        ]);

        foreach ([
            'kirby-proofreader/pages/editorial-review/optimize',
            'kirby-proofreader/files/pages+editorial-review+files+missing.jpg/optimize',
            'kirby-proofreader/site/optimize',
            'kirby-proofreader/users/test-admin/optimize',
        ] as $route) {
            foreach ([true, false] as $preview) {
                try {
                    $this->callProofreaderRoute($route, ['preview' => $preview], 'no-access@kirby-proofreader.test');
                    self::fail($route . ' answered a user without access');
                } catch (NotFoundException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        self::assertFalse($this->hasChanges('editorial-review'));
    }

    public function testProofreaderRouteSavesOnlyWithThePermissionToUpdate(): void
    {
        $this->bootKirby([
            'roles' => [
                ['name' => 'admin'],
                ['name' => 'reader', 'permissions' => ['pages' => ['update' => false]]],
            ],
            'users' => [
                ['email' => 'admin@kirby-proofreader.test', 'role' => 'admin'],
                ['email' => 'reader@kirby-proofreader.test', 'role' => 'reader'],
            ],
        ]);

        $route  = 'kirby-proofreader/pages/editorial-review/optimize';
        $review = $this->jsonResponse($this->callProofreaderRoute($route, ['preview' => true], 'reader@kirby-proofreader.test'));

        self::assertNotSame([], $review['suggestions']);

        try {
            $this->callProofreaderRoute($route, ['preview' => false], 'reader@kirby-proofreader.test');
            self::fail('The corrections were saved without the permission to update');
        } catch (PermissionException) {
            // neither the corrections nor the title, which comes first
            self::assertFalse($this->hasChanges('editorial-review'));
            self::assertSame('Editorial Review...', $this->kirby->page('editorial-review')?->title()->value());
        }
    }

    public function testProofreaderRoutesNeedALogin(): void
    {
        self::assertNull($this->kirby->clone(['request' => ['method' => 'POST']])->call('kirby-proofreader/site/optimize', 'POST'));

        $this->expectException(AuthException::class);
        $this->callProofreaderRoute('kirby-proofreader/site/optimize', ['preview' => true], null);
    }

    public function testProofreaderRouteSupportsSiteContent(): void
    {
        $response = $this->callProofreaderRoute(
            'kirby-proofreader/site/optimize',
            [
                'preview' => true,
                'rules'   => ['dashes'],
                'fields'  => ['description'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame(['description'], array_unique(array_column($data['suggestions'], 'field')));
        self::assertSame('Description', $data['suggestions'][0]['fieldLabel']);
    }

    public function testProofreaderRouteSupportsPageFileContent(): void
    {
        $root = dirname(__DIR__, 2);
        $parentDir = $root . '/playground/content/kontext';
        $pageDir = $parentDir . '/heizen-mit-einem-eisspeicher';
        $blueprintDir = $root . '/playground/site/blueprints/files';
        $blueprintFile = $blueprintDir . '/image.yml';
        $parentContent = $parentDir . '/about.en.txt';
        $pageContent = $pageDir . '/about.en.txt';
        $filename = 'mlzd_msb_maison-del-la-sante_schnitt.png';
        $file = $pageDir . '/' . $filename;
        $content = $pageDir . '/' . $filename . '.en.txt';
        $changes = $pageDir . '/_changes/' . $filename . '.en.txt';
        $imageBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAFgwJ/lCwL8AAAAABJRU5ErkJggg==',
            true
        );

        if ($imageBytes === false) {
            throw new \RuntimeException('Unable to decode test image');
        }

        if (is_dir($blueprintDir) === false) {
            mkdir($blueprintDir, 0777, true);
        }

        if (is_dir($pageDir) === false) {
            mkdir($pageDir, 0777, true);
        }

        file_put_contents($blueprintFile, <<<YAML
title: Image

buttons:
  proofreader: true

fields:
  alt:
    label: Alt text
    type: text
  caption:
    label: Caption
    type: textarea
YAML);
        file_put_contents($parentContent, <<<TXT
Title: Kontext
TXT);
        file_put_contents($pageContent, <<<TXT
Title: Heizen mit einem Eisspeicher
TXT);
        file_put_contents($file, $imageBytes);
        file_put_contents($content, <<<TXT
Template: image

----

Alt: Image...

----

Caption: Range 2020 - 2024
TXT);

        try {
            $this->bootKirby()->impersonate('kirby');

            $response = $this->callProofreaderRoute(
                'kirby-proofreader/files/pages+kontext+heizen-mit-einem-eisspeicher+files+' . $filename . '/optimize',
                [
                    'preview' => true,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['alt'],
                ]
            );
            $data = $this->jsonResponse($response);

            self::assertSame('ok', $data['status']);
            self::assertSame(['alt'], array_unique(array_column($data['suggestions'], 'field')));
            self::assertSame('Alt text', $data['suggestions'][0]['fieldLabel']);

            $response = $this->callProofreaderRoute(
                'kirby-proofreader/files/pages+kontext+heizen-mit-einem-eisspeicher+files+' . $filename . '/optimize',
                [
                    'preview' => false,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['alt'],
                ]
            );
            $data = $this->jsonResponse($response);
            $fileModel = $this->kirby
                ->page('kontext/heizen-mit-einem-eisspeicher')
                ?->file($filename);
            $language = $this->kirby->language('en') ?? 'default';

            self::assertSame('ok', $data['status']);
            self::assertSame(['alt'], $data['changedFields']);
            self::assertSame('Image…', $data['diffs']['alt']['to']);
            self::assertSame('Image…', $fileModel?->version('changes')->content($language)->get('alt')->value());
        } finally {
            foreach ([$changes, $content, $file, $pageContent, $parentContent, $blueprintFile] as $fixture) {
                if (is_file($fixture)) {
                    unlink($fixture);
                }
            }

            $changesDir = dirname($changes);
            if (is_dir($changesDir) && count(scandir($changesDir) ?: []) === 2) {
                rmdir($changesDir);
            }

            if (is_dir($blueprintDir) && count(scandir($blueprintDir) ?: []) === 2) {
                rmdir($blueprintDir);
            }

            if (is_dir($pageDir) && count(scandir($pageDir) ?: []) === 2) {
                rmdir($pageDir);
            }

            if (is_dir($parentDir) && count(scandir($parentDir) ?: []) === 2) {
                rmdir($parentDir);
            }
        }
    }

    public function testProofreaderRouteSupportsUserContent(): void
    {
        $root = dirname(__DIR__, 2);
        $blueprintDir = $root . '/playground/site/blueprints/users';
        $blueprintFile = $blueprintDir . '/admin.yml';
        $originalBlueprint = is_file($blueprintFile) ? file_get_contents($blueprintFile) : null;
        $user = null;

        if ($originalBlueprint === false) {
            $originalBlueprint = null;
        }

        if (is_dir($blueprintDir) === false) {
            mkdir($blueprintDir, 0777, true);
        }

        file_put_contents($blueprintFile, <<<YAML
title: Admin

buttons:
  proofreader: true

fields:
  bio:
    label: Bio
    type: textarea
YAML);

        try {
            $user = $this->kirby->users()->create([
                'email'    => 'profile-user-' . uniqid() . '@kirby-proofreader.test',
                'name'     => 'Profile User',
                'role'     => 'admin',
                'password' => 'test-password',
                'content'  => [
                    'bio' => 'Profile...',
                ],
            ]);

            $response = $this->callProofreaderRoute(
                'kirby-proofreader/users/' . rawurlencode($user->id()) . '/optimize',
                [
                    'preview' => true,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['bio'],
                ]
            );
            $data = $this->jsonResponse($response);

            self::assertSame('ok', $data['status']);
            self::assertSame(['bio'], array_unique(array_column($data['suggestions'], 'field')));
            self::assertSame('Bio', $data['suggestions'][0]['fieldLabel']);

            $response = $this->callProofreaderRoute(
                'kirby-proofreader/users/' . rawurlencode($user->id()) . '/optimize',
                [
                    'preview' => false,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['bio'],
                ]
            );
            $data = $this->jsonResponse($response);
            $language = $this->kirby->language('en') ?? 'default';
            $updatedUser = $this->kirby->user($user->id());

            self::assertSame('ok', $data['status']);
            self::assertSame(['bio'], $data['changedFields']);
            self::assertSame('Profile…', $data['diffs']['bio']['to']);
            self::assertSame('Profile…', $updatedUser?->version('changes')->content($language)->get('bio')->value());
        } finally {
            $user?->delete();

            if ($originalBlueprint !== null) {
                file_put_contents($blueprintFile, $originalBlueprint);
            } elseif (is_file($blueprintFile)) {
                unlink($blueprintFile);
            }

            if (is_dir($blueprintDir) && count(scandir($blueprintDir) ?: []) === 2) {
                rmdir($blueprintDir);
            }
        }
    }

    public function testProofreaderRouteSupportsBlueprintAreaContent(): void
    {
        $root = dirname(__DIR__, 2);
        $siblingBlueprintAreas = dirname($root) . '/kirby-blueprint-areas';

        if (is_dir($siblingBlueprintAreas) === false) {
            $this->markTestSkipped('Sibling kirby-blueprint-areas checkout is not available.');
        }

        $this->bootKirby([], [
            'kirby-blueprint-areas' => $siblingBlueprintAreas,
        ])->impersonate('kirby');

        $areaDir = $root . '/playground/site/blueprints/areas';
        $areaBlueprint = $areaDir . '/proofreader-area.yml';
        $pageDir = $root . '/playground/content/proofreader-area-test';
        $pageContent = $pageDir . '/about.en.txt';
        $pageChanges = $pageDir . '/_changes/about.en.txt';

        if (is_dir($areaDir) === false) {
            mkdir($areaDir, 0777, true);
        }

        if (is_dir($pageDir) === false) {
            mkdir($pageDir, 0777, true);
        }

        file_put_contents($areaBlueprint, <<<YAML
title: Proofreader Area
query: site.find("proofreader-area-test")

buttons:
  proofreader: true

fields:
  area_text:
    label: Area text
    type: text
YAML);
        file_put_contents($pageContent, <<<TXT
Title: Proofreader Area Test

----

Area_text: Area...
TXT);

        try {
            $response = $this->callProofreaderRoute(
                'kirby-proofreader/areas/proofreader-area/optimize',
                [
                    'preview' => true,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['area_text'],
                ]
            );
            $data = $this->jsonResponse($response);

            self::assertSame('ok', $data['status']);
            self::assertSame(['area_text'], array_unique(array_column($data['suggestions'], 'field')));
            self::assertSame('Area text', $data['suggestions'][0]['fieldLabel']);

            $response = $this->callProofreaderRoute(
                'kirby-proofreader/areas/proofreader-area/optimize',
                [
                    'preview' => false,
                    'rules'   => ['ellipsis'],
                    'fields'  => ['area_text'],
                ]
            );
            $data = $this->jsonResponse($response);
            $page = $this->kirby->page('proofreader-area-test');
            $language = $this->kirby->language('en') ?? 'default';

            self::assertSame('ok', $data['status']);
            self::assertSame(['area_text'], $data['changedFields']);
            self::assertSame('Area…', $data['diffs']['area_text']['to']);
            self::assertSame('Area…', $page?->version('changes')->content($language)->get('area_text')->value());
        } finally {
            foreach ([$pageChanges, $pageContent, $areaBlueprint] as $fixture) {
                if (is_file($fixture)) {
                    unlink($fixture);
                }
            }

            $changesDir = dirname($pageChanges);
            if (is_dir($changesDir) && count(scandir($changesDir) ?: []) === 2) {
                rmdir($changesDir);
            }

            if (is_dir($pageDir) && count(scandir($pageDir) ?: []) === 2) {
                rmdir($pageDir);
            }
        }
    }

    public function testOptionalDimensionRuleCanReviewPlaygroundContent(): void
    {
        $this->bootKirby([
            'options' => [
                'grommasdietz.proofreader' => [
                    'rules' => [
                        'unicode',
                        'ellipsis',
                        'quotes',
                        'dashes',
                        'spaces',
                        'dimensions',
                    ],
                ],
            ],
        ])->impersonate('kirby');

        $response = $this->callProofreaderRoute(
            'kirby-proofreader/pages/editorial-review/optimize',
            [
                'preview' => true,
                'rules'   => ['dimensions'],
                'fields'  => ['summary'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame(['dimensions'], array_unique(array_column($data['suggestions'], 'rule')));
        self::assertSame(['summary'], array_unique(array_column($data['suggestions'], 'field')));
    }

    public function testProofreaderRoutePreservesIsoDatesInIncludedFields(): void
    {
        $this->bootKirby([
            'options' => [
                'grommasdietz.proofreader' => [
                    'fields' => [
                        'include' => [
                            'names' => [
                                'date' => 'plain',
                            ],
                        ],
                    ],
                ],
            ],
        ])->impersonate('kirby');

        $response = $this->callProofreaderRoute(
            'kirby-proofreader/pages/editorial-review/optimize',
            [
                'preview' => true,
                'rules'   => ['dashes'],
                'fields'  => ['date'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame([], $data['suggestions']);
        self::assertSame([], $data['changedFields']);
    }

    public function testProofreaderRouteHonorsConfiguredFieldExcludes(): void
    {
        $this->bootKirby([
            'options' => [
                'grommasdietz.proofreader' => [
                    'fields' => [
                        'exclude' => [
                            'names' => ['summary'],
                        ],
                    ],
                ],
            ],
        ])->impersonate('kirby');

        $response = $this->callProofreaderRoute(
            'kirby-proofreader/pages/editorial-review/optimize',
            [
                'preview' => true,
                'rules'   => ['dashes', 'spaces', 'dimensions'],
                'fields'  => ['summary'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame([], $data['suggestions']);
        self::assertSame([], $data['changedFields']);
        self::assertSame([], $data['diffs']);
    }

    public function testListFieldCanReviewPlaygroundContent(): void
    {
        $response = $this->callProofreaderRoute(
            'kirby-proofreader/pages/editorial-review/optimize',
            [
                'preview' => true,
                'rules'   => ['ellipsis', 'dashes'],
                'fields'  => ['checklist'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame(['checklist'], array_unique(array_column($data['suggestions'], 'field')));
        self::assertContains('ellipsis', array_column($data['suggestions'], 'rule'));
        self::assertContains('dashes', array_column($data['suggestions'], 'rule'));
    }

    public function testEntriesFieldCanReviewPlaygroundContent(): void
    {
        $response = $this->callProofreaderRoute(
            'kirby-proofreader/pages/editorial-review/optimize',
            [
                'preview' => true,
                'rules'   => ['ellipsis', 'dashes'],
                'fields'  => ['milestones'],
            ]
        );
        $data = $this->jsonResponse($response);

        self::assertSame('ok', $data['status']);
        self::assertSame(['milestones'], array_unique(array_column($data['suggestions'], 'field')));
        self::assertContains('ellipsis', array_column($data['suggestions'], 'rule'));
        self::assertContains('dashes', array_column($data['suggestions'], 'rule'));
        self::assertContains('Milestones -> Entry 1', array_column($data['suggestions'], 'pathLabel'));
        self::assertContains('Milestones -> Entry 2', array_column($data['suggestions'], 'pathLabel'));
        self::assertSame(['milestones'], $data['changedFields']);
        self::assertContains('Review kickoff…', \Kirby\Data\Yaml::decode($data['diffs']['milestones']['to']));
        self::assertContains('Range 2020 – 2021', \Kirby\Data\Yaml::decode($data['diffs']['milestones']['to']));
    }

    public function testUsersCanBeCreatedAndDeleted(): void
    {
        // Clean up any leftover test users from a prior run
        // (prepareAccounts is non-destructive to support seeded users)
        foreach (['primary-admin@kirby-proofreader.test', 'secondary-admin@kirby-proofreader.test'] as $email) {
            $existing = $this->kirby->user($email);
            $existing?->delete();
        }

        // seedUsers() creates a default admin during boot
        $seededCount = $this->kirby->users()->count();
        self::assertGreaterThanOrEqual(1, $seededCount);

        $primaryAdmin = $this->kirby->users()->create([
            'email' => 'primary-admin@kirby-proofreader.test',
            'name' => 'Primary Admin',
            'role' => 'admin',
            'password' => 'test-password',
        ]);

        $secondaryAdmin = $this->kirby->users()->create([
            'email' => 'secondary-admin@kirby-proofreader.test',
            'name' => 'Secondary Admin',
            'role' => 'admin',
            'password' => 'test-password',
        ]);

        self::assertSame('admin', $primaryAdmin->role()->name());
        self::assertSame('admin', $secondaryAdmin->role()->name());
        self::assertCount($seededCount + 2, $this->kirby->users());

        $secondaryAdmin->delete();

        self::assertCount($seededCount + 1, $this->kirby->users());
        self::assertNotNull(
            $this->kirby->user('primary-admin@kirby-proofreader.test')
        );

        // Clean up test-created user so it doesn't persist on disk
        $primaryAdmin->delete();
    }

    /**
     * @param array<string, mixed> $body
     */
    private function callProofreaderRoute(string $path, array $body, string|null $user = 'kirby'): Response
    {
        $this->kirby = $this->kirby->clone([
            'request' => [
                'method'  => 'POST',
                'body'    => $body,
                'headers' => [
                    'x-language' => 'en',
                ],
            ],
            'options' => [
                ...$this->kirby->options(),
                'api' => ['allowImpersonation' => true],
            ],
        ]);
        $this->kirby->impersonate($user);

        $response = $this->kirby->api()->call($path, 'POST');

        self::assertInstanceOf(Response::class, $response);

        return $response;
    }

    private function hasChanges(string $page): bool
    {
        return $this->kirby->page($page)?->version('changes')->exists($this->kirby->language('en') ?? 'default') === true;
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonResponse(Response $response): array
    {
        $data = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);

        if (is_array($data) === false) {
            throw new \RuntimeException('Proofreader route did not return a JSON object');
        }

        return $data;
    }
}
