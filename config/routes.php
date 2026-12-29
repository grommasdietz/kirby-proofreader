<?php

declare(strict_types = 1);

use GrommasDietz\Proofreader\Proofreader;
use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Find;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Cms\User;
use Kirby\Exception\NotFoundException;
use Kirby\Exception\PermissionException;
use Kirby\Http\Response;

$resolveLanguage = static function (App $kirby): array {
    $langCode = $kirby->request()->header('x-language');

    $language = $kirby->multilang() === true && $langCode !== null && $langCode !== ''
        ? $kirby->language($langCode) ?? $kirby->defaultLanguage()
        : null;
    $ruleLanguage = $language?->code();
    $languageCode = $ruleLanguage !== '' ? $ruleLanguage : null;

    return [$language ?? 'default', $languageCode, $ruleLanguage];
};

/**
 * @return array{rules:list<string>, suggestions:list<array<string, string>>, fixed:array<string, mixed>}
 */
$reviewContent = static function (
    array $content,
    array $blueprintFields,
    array $body,
    string|null $ruleLanguage
): array {
    $rules = is_array($body['rules'] ?? null)
        ? array_values(array_filter($body['rules'], 'is_string'))
        : null;
    $fields = is_array($body['fields'] ?? null)
        ? array_values(array_filter($body['fields'], 'is_string'))
        : null;

    return Proofreader::reviewFields(
        $content,
        $blueprintFields,
        $rules,
        $ruleLanguage,
        $fields
    );
};

/**
 * @param array<string, mixed> $content
 * @param array<string, mixed> $fixed
 * @return array<string, array{from:mixed,to:mixed}>
 */
$diffFields = static function (array $content, array $fixed): array {
    $diffs = [];

    foreach ($fixed as $key => $value) {
        $origKey = (string)$key;
        if (isset($content[$origKey]) && $value !== $content[$origKey]) {
            $diffs[$origKey] = ['from' => $content[$origKey], 'to' => $value];
        }
    }

    return $diffs;
};

/**
 * @param Page|Site|File|User $model
 */
$optimizeModel = static function (Page|Site|File|User $model) use (
    $resolveLanguage,
    $reviewContent,
    $diffFields
): Response {
    $kirby   = App::instance();
    $body    = $kirby->request()->body()->toArray();
    $preview = ($body['preview'] ?? false) === true;

    [$language, $languageCode, $ruleLanguage] = $resolveLanguage($kirby);

    $changesVersion = $model->version('changes');
    $latestVersion  = $model->version('latest');
    $sourceVersion  = $changesVersion->exists($language) ? $changesVersion : $latestVersion;
    $content        = $sourceVersion->content($language)->toArray();

    // A title the user may not change is left out of the review. Kirby's title
    // action would reject it and keep the other corrections from being saved.
    if (
        ($model instanceof Page || $model instanceof Site) &&
        $model->guards()->isAvailable('changeTitle') === false
    ) {
        $fields = is_array($body['fields'] ?? null)
            ? $body['fields']
            : array_map('strval', array_keys($content));
        $body['fields'] = array_filter(
            $fields,
            static fn (mixed $field): bool => is_string($field) && strtolower($field) !== 'title'
        );
    }

    $review = $reviewContent($content, $model->blueprint()->fields(), $body, $ruleLanguage);
    $fixed = $review['fixed'];
    $diffs = $diffFields($content, $fixed);

    if ($preview === false) {
        $titleKey = null;

        foreach (array_keys($fixed) as $key) {
            if (strtolower((string)$key) === 'title') {
                $titleKey = (string)$key;
                break;
            }
        }

        $hasTitleChange = ($model instanceof Page || $model instanceof Site) &&
            $titleKey !== null &&
            array_key_exists($titleKey, $diffs);
        $contentDiffs   = $hasTitleChange === true
            ? array_filter(
                $diffs,
                static fn (string $key): bool => strtolower($key) !== 'title',
                ARRAY_FILTER_USE_KEY
            )
            : $diffs;

        // Versions save without a check of their own, as Kirby's controller for
        // changes does it. Checked first, so that the title alone does not change.
        if ($contentDiffs !== [] && $model->guards()->isAvailable('update') === false) {
            throw new PermissionException(key: 'version.save.permission');
        }

        // Titles are stored through Kirby's native action so permissions,
        // hooks and existing changes-version syncing still apply.
        if ($hasTitleChange === true && $titleKey !== null) {
            $model = $model->changeTitle((string)$fixed[$titleKey], $languageCode);
            $changesVersion = $model->version('changes');
        }

        if ($contentDiffs !== []) {
            $changesVersion->save($fixed, $language);
        }
    }

    return Response::json([
        'status'        => 'ok',
        'preview'       => $preview,
        'rules'         => $review['rules'],
        'availableRules' => Proofreader::rulesForPanel(),
        'suggestions'   => $review['suggestions'],
        'changedFields' => array_keys($diffs),
        'diffs'         => $diffs,
    ]);
};

/**
 * Finds a file that the user may access by its path in the Panel, such as
 * `pages/parent/child/files/image.jpg` with `+` for each slash
 */
$findFile = static function (string $encodedPath): File {
    $path = rawurldecode(str_replace('+', '/', $encodedPath));

    if (preg_match('#^(?:(site|account|users/[^/]+|pages/.+)/)?files/([^/]+)$#', $path, $match) !== 1) {
        throw new NotFoundException(key: 'file.notFound', data: ['filename' => basename($path)]);
    }

    $parent = $match[1] !== '' ? $match[1] : 'site';

    if (str_starts_with($parent, 'pages/') === true) {
        $parent = 'pages/' . str_replace('/', '+', substr($parent, 6));
    }

    return Find::file($parent, rawurlencode($match[2]))
        ?? throw new NotFoundException(key: 'file.notFound', data: ['filename' => $match[2]]);
};

/**
 * @return array<string, array<string, mixed>>
 */
$collectAreaFields = static function (array $layout): array {
    $fields = [];
    $tabs = $layout['tabs'] ?? [];

    if (is_array($tabs) === false) {
        return [];
    }

    foreach ($tabs as $tab) {
        if (is_array($tab) === false) {
            continue;
        }

        $columns = $tab['columns'] ?? [];
        if (is_array($columns) === false) {
            continue;
        }

        foreach ($columns as $column) {
            if (is_array($column) === false) {
                continue;
            }

            foreach (($column['fields'] ?? []) as $name => $field) {
                if (is_array($field) === false) {
                    continue;
                }
                $fields[(string)$name] = $field;
            }
        }
    }

    return $fields;
};

$optimizeArea = static function (string $areaName) use (
    $resolveLanguage,
    $collectAreaFields,
    $reviewContent,
    $diffFields
): Response {
    $kirby = App::instance();
    $body  = $kirby->request()->body()->toArray();
    $areaClass = 'GrommasDietz\\Areas\\BlueprintAreas';

    if (
        class_exists($areaClass) === false ||
        method_exists($areaClass, 'view') === false ||
        method_exists($areaClass, 'draft') === false
    ) {
        return Response::json(
            ['status' => 'error', 'message' => 'Blueprint Areas not available'],
            404
        );
    }

    [$language, $languageCode, $ruleLanguage] = $resolveLanguage($kirby);

    if (is_string($languageCode)) {
        $kirby->setCurrentLanguage($languageCode);
        $kirby->setCurrentTranslation($languageCode);
    }

    /** @var array<string, mixed> $view */
    $view = \call_user_func([$areaClass, 'view'], rawurldecode($areaName));
    $content = is_array($view['values'] ?? null) ? $view['values'] : [];
    $layout = is_array($view['layout'] ?? null) ? $view['layout'] : [];
    $blueprintFields = $collectAreaFields($layout);

    $review = $reviewContent($content, $blueprintFields, $body, $ruleLanguage);
    $fixed = $review['fixed'];
    $diffs = $diffFields($content, $fixed);
    $preview = ($body['preview'] ?? false) === true;

    if ($preview === false && $diffs !== []) {
        \call_user_func([$areaClass, 'draft'], rawurldecode($areaName), $fixed);
    }

    return Response::json([
        'status'        => 'ok',
        'preview'       => $preview,
        'rules'         => $review['rules'],
        'availableRules' => Proofreader::rulesForPanel(),
        'suggestions'   => $review['suggestions'],
        'changedFields' => array_keys($diffs),
        'diffs'         => $diffs,
    ]);
};

// Routes of Kirby's API, which asks for a login and a CSRF token. `Find` answers
// with "not found" for each model that the user has no access to.
return [
    [
        'pattern' => 'kirby-proofreader/site/optimize',
        'method'  => 'POST',
        'action'  => fn (): Response => $optimizeModel(Find::site()),
    ],
    [
        'pattern' => 'kirby-proofreader/pages/(:any)/optimize',
        'method'  => 'POST',
        // the Panel writes `+` for each slash of an ID
        'action'  => fn (string $id): Response => $optimizeModel(Find::page($id) ?? throw new NotFoundException(key: 'page.notFound')),
    ],
    [
        'pattern' => 'kirby-proofreader/users/(:any)/optimize',
        'method'  => 'POST',
        'action'  => fn (string $id): Response => $optimizeModel(Find::user(rawurldecode($id))),
    ],
    [
        'pattern' => 'kirby-proofreader/account/optimize',
        'method'  => 'POST',
        'action'  => fn (): Response => $optimizeModel(Find::user()),
    ],
    [
        'pattern' => 'kirby-proofreader/files/(:any)/optimize',
        'method'  => 'POST',
        'action'  => fn (string $path): Response => $optimizeModel($findFile($path)),
    ],
    [
        'pattern' => 'kirby-proofreader/areas/(:any)/optimize',
        'method'  => 'POST',
        'action'  => fn (string $name): Response => $optimizeArea($name),
    ],
];
