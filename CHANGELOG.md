# Changelog

## 2.2.0 (2026-12-02)

### ✨ Features
- Accelerated furnaces that are smelting show a small flame and smoke above them every 3 seconds, to the players within
  16 blocks, so it can be seen which furnaces are accelerated. `show-particles: false` in `config.yml` turns it off
  (`SmeltingAccelerator::setShowParticles()` at runtime).

### ♻️ Changes
- Config values are read with [presentkim/config-reader](https://github.com/presentkim-pm/config-reader): invalid values now log a warning with the full key and fall back to the default
- Invalid `accelerate-multiplier` values no longer disable the plugin: a number below 1 is raised to 1, and a value that is not a number falls back to 2
- An `update-delay` that is not a number falls back to 0.25 seconds (it was 0.05 seconds)

## 2.1.0 (2026-12-01)

### ✨ Features
- `accelerate-multiplier` accepts decimals (for example `1.5`) and can be set for each furnace type (`furnace`,
  `blast-furnace`, `smoker`). A single number still applies to every type, so 2.0.0 configs keep working. `1` turns the
  acceleration off for that type.
- Furnaces that were burning when the server stopped (or when their chunk was unloaded) are accelerated as soon as their
  chunk loads, instead of waiting for the next fuel item or for a player to open them.

### 🔄 Changes
- API: `getAccelerateMultiplier(FurnaceType $type = FurnaceType::FURNACE) : float` and
  `setAccelerateMultiplier(float $multiplier, ?FurnaceType $type = null)` (`null` sets every type). The return type
  changed from `int` to `float`.
- `SmeltingAccelerator` is constructed with a `Settings` instead of the multiplier and the delay.

### 🐛 Fixes
- One tick of the extra cook time was dropped on every update, so `2` with the default `0.25` seconds delay was only
  1.8 times faster, and an `update-delay` of one tick did not accelerate at all.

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
