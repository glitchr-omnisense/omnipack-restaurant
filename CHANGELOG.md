# Changelog

## Unreleased

- omnisense/omnibase 8.0 too (`^7.2|^8.0`), which moved the demonstration out of the core into omnibridge/demo: the
  pack does not require it, it suggests it. Its demonstration accounts (`src/Demo`) are declared where the package is
  installed and left out otherwise - `config/services.php` loads them only when `Base\Demo\DemoAccountProviderInterface`
  exists, and Symfony never loads an excluded class -, so `composer remove omnibridge/demo` leaves the pack working.

All notable changes to omnibase/restaurant. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions [Semantic Versioning](https://semver.org/).

## [4.0.0]

Doctrine is the site's choice: no Doctrine package is required (omnisense/omnibase 7.2, omnibridge/symfony 3.2,
omnipack/marketplace 4.0).

### Changed

- `doctrine/orm` and `doctrine/doctrine-bundle` leave `require`; they stay in `require-dev` for the Doctrine half of
  the suite. A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent`. `doctrine/collections` (the entities' collections, no ORM) is required;
  `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`, `omnipack/marketplace` `^4.0`.
- The UTC moments' columns name their type by its name, `'utc_datetime_immutable'`, in place of
  `Base\Database\Type\UtcDateTimeImmutableType::NAME`: that class is omnibridge/doctrine's, and the entities could
  not be described where it is not installed (Reservation, Order\Session, Order\Ticket, PlatformEvent).

### Added

- `tests/Kernel/WithoutDoctrineTest`: the bundle on `Base\Testing\PackageKernel` with Doctrine's namespaces absent,
  the schema made by `omnibridge:schema:create`, a reservation written and read back, its `#[PreUpdate] touch()` run
  on Eloquent (omnibridge/eloquent 2.2), and `Omnifood\Receiver` built without Doctrine's registry.

## [3.0.0]

The bundle presumes no persistence: omnibridge/doctrine is suggested.

### Changed

- `omnibridge/doctrine` moves from `require` to `suggest` (and `require-dev`); the bundle names no Doctrine ORM,
  DBAL, Persistence or bridge class.
- **Breaking:** `EventListener\RevisionListener` (Doctrine's `onFlush` and `postFlush`) is replaced by
  `EntitySubscriber\Revisions`, a listener of omnibase's neutral lifecycle (`Base\Contract\Lifecycle\OnFlush` and
  `PostFlush`, read through `Base\Contract\Schedule`): the revision grows on any persistence.
- `Omnifood\Receiver` catches the core's `Base\Database\Exception\UniqueConstraintViolation` in place of DBAL's
  for a platform's repeated event; its `ManagerRegistry` argument is gone - Doctrine's registry is asked, when it
  is there, only to open again an entity manager the refused flush closed.
- `omnipack/marketplace` `^2.0|^3.0`.

### Added

- `tests/Kernel/WithoutSuggestedPackagesTest`: no persistence named, the revision on the neutral lifecycle, the
  bundle boots.

## [2.0.1]

- omnibridge/doctrine `^3.0|^4.0`: the bundle runs on omnibridge/doctrine 4.0 (dates read as `\DateTimeImmutable` in UTC) as on 3.x.

## [2.0.0]

omnibase/restaurant 2.0.0: the restaurant of omnibase sites (menu, rooms and tables, reservations, table orders and
the pass, take-home shop, delivery platforms through omnisense/omnifood) on the agnostic persistence. Its repositories
extend `Base\Database\Repository\ServiceEntityRepository` and query in omnibase's finder language; its services write
through `Base\Contract\UnitOfWork`. The code names `Base\` and its own `Base\Restaurant\` only. Requires
omnisense/omnibase `^7.0` and the omnibridge bridges at their new majors (omnibridge/symfony and
omnibridge/doctrine `^3.0`, omnibridge/eloquent `^2.0`).

## [1.0.2] — 2026-11-14

### Changed
- Accepts omnisense/omnibase 6.0 beside 5.1 (`^5.1 || ^6.0`) and omnibridge/symfony 2.0 beside 1.1 (`^1.1 || ^2.0`), and
  omnibridge/doctrine 2.0 beside 1.0 (`^1.0 || ^2.0`): the bundle names none of what 6.0 removes (the former names,
  BaseTrait's framework accessors, the dispatchers' former hooks, the union-typed arguments), so the same code runs on
  both.

## [1.0.1] — 2026-11-14

### Changed
- The bundle's classes extend omnibridge/symfony's `AbstractBaseBundle`, `AbstractBaseExtension` and
  `AbstractBaseConfiguration` by their names (`Omnibridge\Symfony\Omnibase\Bundle\*`), no longer by the former
  `Base\Bundle\*` ones, which omnisense/omnibase keeps only as aliases until 6.0. The same classes: nothing changes for
  an application.

## [1.0.0] — 2026-11-13

### Changed
- First stable release: installs with the default minimum-stability. Requires omnisense/omnibase `^5.1` (no longer
  the 3.0, 4.0 or 5.0 development branches), omnibridge/symfony `^1.1`, omnibase/admin and omnibase/marketplace `^1.0`, without `@dev`; `minimum-stability: dev` removed;
  branch alias `dev-main` = `1.x-dev`.
- CI: glitchr-studio/ci's package workflow (validate, PHPUnit, PHPStan level 5 with a baseline, a consumer install)
  and release workflow on a `v*` tag.
- README: the install line, how to enable the bundle under Symfony, a first use.

### Fixed
- Requires doctrine/doctrine-bundle and omnibridge/doctrine, whose classes `src/` uses: they came only with a host
  application (omnibridge/symfony suggests them), so the bundle installed alone failed to load its repositories.
- Neutral example data in docs and tests.
