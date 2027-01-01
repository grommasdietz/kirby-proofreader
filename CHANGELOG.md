# [2.1.0](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.5...v2.1.0) (2027-01-01)

### Features

* **currencies:** recognize more currencies and forms of prices ([1d7677e](https://github.com/grommasdietz/kirby-proofreader/commit/1d7677edcffa75a2955dc6b3b856c7e049f2c8ad))

## [2.0.5](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.4...v2.0.5) (2026-12-24)

### Bug Fixes

* check the permissions of the user for each reviewed model ([#43](https://github.com/grommasdietz/kirby-proofreader/issues/43)) ([25a5ad8](https://github.com/grommasdietz/kirby-proofreader/commit/25a5ad8964ab5b3639e141f63eabebc78bf67058))

## [2.0.4](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.3...v2.0.4) (2026-12-24)

### Bug Fixes

* change only what a suggestion shows ([a8d5332](https://github.com/grommasdietz/kirby-proofreader/commit/a8d5332a2c36a45d13a98908d3f932ee76721224))

## [2.0.3](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.2...v2.0.3) (2026-12-22)

### Bug Fixes

* **panel:** skip title suggestions the user may not change ([9cfaa2f](https://github.com/grommasdietz/kirby-proofreader/commit/9cfaa2f5d378466ddba8594baf18a95576af6c65))

## [2.0.2](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.1...v2.0.2) (2026-12-04)

### Bug Fixes

* **panel:** restore native proofreader button sizing ([103197b](https://github.com/grommasdietz/kirby-proofreader/commit/103197bf785e604f7b31a9dbd9d514b550c2f8c3))

## [2.0.1](https://github.com/grommasdietz/kirby-proofreader/compare/v2.0.0...v2.0.1) (2026-11-29)


### Bug Fixes

* **release:** keep the kirbyup config out of the archive ([7fd49d9](https://github.com/grommasdietz/kirby-proofreader/commit/7fd49d972e4706d55fde01842d4faf0c188b86e7))

# [2.0.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.14.3...v2.0.0) (2026-11-24)


* feat!: migrate Proofreader to Kirby 6 ([3f54de3](https://github.com/grommasdietz/kirby-proofreader/commit/3f54de314ae2b374e91eb250a05a0efb3f8f8aad))


### Bug Fixes

* **proofreader:** normalize content language and input types ([b31b605](https://github.com/grommasdietz/kirby-proofreader/commit/b31b605d739bf0a4b7ecdfa7b69f042ee7d8827f))


### BREAKING CHANGES

* Requires Kirby 6 and PHP 8.3.
Panel assets use Vue 3 and Blueprint Areas integration reads native field layouts.

## [1.14.3](https://github.com/grommasdietz/kirby-proofreader/compare/v1.14.2...v1.14.3) (2026-11-19)


### Bug Fixes

* **proofreader:** normalize content language and input types ([db6f3dd](https://github.com/grommasdietz/kirby-proofreader/commit/db6f3dd0a99ab69b9ab97df7a5dfbd8ae4eec9f5))

## [1.14.2](https://github.com/grommasdietz/kirby-proofreader/compare/v1.13.0...v1.14.2) (2026-11-17)

Replaces the withdrawn 1.14.0 and 1.14.1 releases. Packagist keeps stable version
references immutable, including soft-deleted versions; 1.14.2 publishes the final
implementation under a fresh tag. Currency corrections use nonbreaking Unicode
spacing without adding project-specific markup.


### Bug Fixes

* **panel:** report success after the view reload ([66e7c49](https://github.com/grommasdietz/kirby-proofreader/commit/66e7c49d0e54a77edd3e9036aab46e7c37dd2896))


### Features

* **currencies:** localize price decimals and bind currency spacing ([09432f5](https://github.com/grommasdietz/kirby-proofreader/commit/09432f53440dcc7714860f5c8bcb0adf047732b8))
* **typography:** share language profiles across integrations ([0ec2709](https://github.com/grommasdietz/kirby-proofreader/commit/0ec2709db6fa53f1d955ca19d5acfd4eb5ce4c25))

# [1.13.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.12.0...v1.13.0) (2026-10-22)


### Features

* **typography:** improve content corrections and optional rules ([f436568](https://github.com/grommasdietz/kirby-proofreader/commit/f4365684e00cccae8168dbec86226e61cb762b71))

# [1.12.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.11.1...v1.12.0) (2026-10-21)


### Features

* **cli:** review and fix user profile content ([7402cd6](https://github.com/grommasdietz/kirby-proofreader/commit/7402cd6b5dd721c6d9347a6aaa1359a951a149ad))

## [1.11.1](https://github.com/grommasdietz/kirby-proofreader/compare/v1.11.0...v1.11.1) (2026-10-05)


### Bug Fixes

* restore builds and align maintenance workflow ([6563f77](https://github.com/grommasdietz/kirby-proofreader/commit/6563f77a9eb5ba512067ab4008a8eb694de7132f))

> [!NOTE]
> Releases 1.9.0, 1.10.0 and 1.11.0 were published before the release workflow persisted generated changelog updates. Their generated notes remain available in the GitHub releases.

# [1.8.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.7.0...v1.8.0) (2026-06-05)


### Bug Fixes

* configure types for browser tests ([e92c218](https://github.com/grommasdietz/kirby-proofreader/commit/e92c2182d413b03cc2b571abef3740625f01e471))


### Features

* **entries:** add entries field support ([105d900](https://github.com/grommasdietz/kirby-proofreader/commit/105d900b555ab82545c4fab957fba036923e6421))
* **entries:** add entries field support ([100ce64](https://github.com/grommasdietz/kirby-proofreader/commit/100ce64c07d106f89ac7a4fe56045b4dc28a146d))

# [1.7.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.6.0...v1.7.0) (2026-05-18)


### Features

* **proofreader:** enhance leading non-breaking space handling and trim paragraph edges ([4073bdc](https://github.com/grommasdietz/kirby-proofreader/commit/4073bdc3620fdb9f751c15ccaa78918a37db8bf3))

# [1.6.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.5.0...v1.6.0) (2026-05-15)


### Features

* **commands:** add filtering for persisted pages in CLI ([7ce5bb5](https://github.com/grommasdietz/kirby-proofreader/commit/7ce5bb5654ae98143c83af5c0b72e2ca2935cdd7))
* **tests:** add test for field lookup key normalization ([89920bf](https://github.com/grommasdietz/kirby-proofreader/commit/89920bf7d19cb6ee47529bfd9e3c9f93b44b436f))

# [1.5.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.4.0...v1.5.0) (2026-05-15)


### Features

* **commands:** add flags for reviewing all pages and children ([b6cc2a6](https://github.com/grommasdietz/kirby-proofreader/commit/b6cc2a6f11e94885ccba3ed7bf86dd7663010130))

# [1.4.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.3.3...v1.4.0) (2026-05-13)


### Features

* **commands:** add CLI commands for typography fixes and reviews ([11a327b](https://github.com/grommasdietz/kirby-proofreader/commit/11a327bc5b1144563fe0a9934d7283bea3210633))
* **docs:** add CLI commands and protect patterns for phone numbers ([6608d72](https://github.com/grommasdietz/kirby-proofreader/commit/6608d72ad76c262870fa3f80474d041286c4eb22))
* **docs:** add protect patterns for typography rules ([3eb97e2](https://github.com/grommasdietz/kirby-proofreader/commit/3eb97e25154a7b92dafb7ef68f6df129e9b22eae))
* **protect:** add phone protection presets and tests ([1db6c23](https://github.com/grommasdietz/kirby-proofreader/commit/1db6c2390349f3e2103a4e944a990cd50cd40965))

## [1.3.3](https://github.com/grommasdietz/kirby-proofreader/compare/v1.3.2...v1.3.3) (2026-05-12)


### Bug Fixes

* **ci:** track plugins dir for psalm path resolution ([a9af7a0](https://github.com/grommasdietz/kirby-proofreader/commit/a9af7a0352cc76107eaec68f6b29f6bfc100e254))

## [1.3.2](https://github.com/grommasdietz/kirby-proofreader/compare/v1.3.1...v1.3.2) (2026-05-12)


### Bug Fixes

* **playground:** update panel site blueprint label to Kirby Playground ([5c619b2](https://github.com/grommasdietz/kirby-proofreader/commit/5c619b2ef3327bd2666c510566ba5d511d391762))

## [1.3.1](https://github.com/grommasdietz/kirby-proofreader/compare/v1.3.0...v1.3.1) (2026-05-12)


### Bug Fixes

* **deps:** update config.platform to 8.3.16 and regenerate lock files ([0e44c7c](https://github.com/grommasdietz/kirby-proofreader/commit/0e44c7cfd7787df56fdc8b21587a8d5da430411a))

# [1.3.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.2.0...v1.3.0) (2026-05-10)


### Features

* **proofreader:** enhance custom field handling and suggestions ([5db2fe8](https://github.com/grommasdietz/kirby-proofreader/commit/5db2fe870a047fc01bf97f2fc338363dcf584d40))

# [1.2.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.1.1...v1.2.0) (2026-05-09)


### Features

* **proofreader:** add support for custom field inclusion/exclusion ([1a9096c](https://github.com/grommasdietz/kirby-proofreader/commit/1a9096c54f1afbf6d224526ebc1b82f136769970))

## [1.1.1](https://github.com/grommasdietz/kirby-proofreader/compare/v1.1.0...v1.1.1) (2026-05-09)


### Bug Fixes

* **proofreader:** improve punctuation spacing handling ([28011eb](https://github.com/grommasdietz/kirby-proofreader/commit/28011eb9555ed8a7b45e902cabf77858f4918ad2))

# [1.1.0](https://github.com/grommasdietz/kirby-proofreader/compare/v1.0.1...v1.1.0) (2026-05-09)


### Features

* **proofreader:** add apostrophe handling and update rules ([c565479](https://github.com/grommasdietz/kirby-proofreader/commit/c565479ca124fd648847ca695a6b61ccbf5c5324))

## [1.0.1](https://github.com/grommasdietz/kirby-proofreader/compare/v1.0.0...v1.0.1) (2026-05-09)


### Bug Fixes

* **dependencies:** update semantic-release packages ([95270a1](https://github.com/grommasdietz/kirby-proofreader/commit/95270a1b72b7ad0fb55b58f47ab215995c923bb7))

# 1.0.0 (2026-05-08)


### Features

* initial release ([4e37e0a](https://github.com/grommasdietz/kirby-proofreader/commit/4e37e0a802a660ef4ef3735d6c4e34ab4d6226c3))

# Changelog

> [!NOTE]
> This file is maintained automatically by semantic-release.
