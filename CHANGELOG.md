# Changelog

## 2.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/SmeltingAccelerator/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing); `plugin.yml` has
  `src-namespace-prefix` and the sources are flattened into `src/`.
- The config parsing moved into the `Settings` class, with PHPUnit tests, and CI / release workflows.
- `update-delay` is now rounded up to whole ticks instead of truncated.

### 🐛 Fixes
- `update-delay` values below `0.05` seconds (for example `0.01`) were truncated to `0` ticks, which made the repeating
  task fail to schedule.
- `SmeltingAccelerator::setUpdateDelay()` stopped the task and never rescheduled it with the new delay.
- Non-numeric values in `config.yml` caused a `TypeError`; they are now reported (multiplier) or corrected (delay).
- The output stack is compared with `Item::canStackWith()` like the server does, instead of `equals()`.
