<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/SmeltingAccelerator/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>SmeltingAccelerator</h3>
  <p align="center">
    A plugin that multiplies the speed of the furnace!

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Multiplies the speed of furnaces (furnace, blast furnace and smoker): smelting, and the fuel it burns, runs
    `accelerate-multiplier` times faster.
  - Only furnaces that are burning (or opened by a player) are tracked and updated.
- **Why it exists**
  - You can increase the speed of the furnace to your wants, and configure `accelerate-multiplier` and `update-delay`
    in `config.yml`.

![Project Preview][project-preview]

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `SmeltingAccelerator.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) `5.x` (PHP 8.x) is kept on
    the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/SmeltingAccelerator/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### Configuration

`plugins/SmeltingAccelerator/config.yml`

| key                     | default | description                                                                                          |
|-------------------------|:-------:|------------------------------------------------------------------------------------------------------|
| `accelerate-multiplier` |   `2`   | Smelting acceleration multiplier. An integer greater than 1 is required, otherwise the plugin disables itself. |
| `update-delay`          | `0.25`  | Update delay in seconds. Higher is cheaper for the CPU, lower checks more often. Rounded up to whole ticks (at least 1). |

### API

```php
use kim\present\smeltingaccelerator\Main;

/** @var Main $plugin */
$accelerator = $plugin->getAccelerator();
$accelerator->setAccelerateMultiplier(4);
$accelerator->setUpdateDelay(10); // ticks
```

---

### License

Distributed under the **LGPL 3.0**. See [LICENSE][license-url] for more information.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/SmeltingAccelerator?display_name=tag&style=for-the-badge&label=VERSION

[release-badge]: https://img.shields.io/github/downloads/presentkim-pm/SmeltingAccelerator/total?style=for-the-badge&label=GITHUB%20

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/SmeltingAccelerator.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/SmeltingAccelerator.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/SmeltingAccelerator/stargazers

[releases-url]: https://github.com/presentkim-pm/SmeltingAccelerator/releases

[issues-url]: https://github.com/presentkim-pm/SmeltingAccelerator/issues

[license-url]: https://github.com/presentkim-pm/SmeltingAccelerator/blob/main/LICENSE

[project-icon]: https://raw.githubusercontent.com/presentkim-pm/SmeltingAccelerator/main/assets/icon.png

[project-preview]: https://raw.githubusercontent.com/presentkim-pm/SmeltingAccelerator/main/assets/preview.gif
