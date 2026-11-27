<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\smeltingaccelerator;

use function ceil;
use function is_int;
use function is_numeric;
use function max;

/**
 * Validated settings of the accelerator, parsed from the plugin config
 */
final readonly class Settings{

    public const DEFAULT_ACCELERATE_MULTIPLIER = 2;
    public const DEFAULT_UPDATE_DELAY_SECONDS = 0.25;

    private const TICKS_PER_SECOND = 20;

    /**
     * @param int $accelerateMultiplier how many times faster the furnace smelts, at least 2
     * @param int $updateDelay          the update delay in ticks, at least 1
     */
    public function __construct(
        public int $accelerateMultiplier,
        public int $updateDelay
    ){}

    /**
     * Parse the settings from the config data.
     *
     * @param array<string, mixed> $data
     * @param string[]             $warnings Output: the warnings about the values that were corrected
     *
     * @throws \InvalidArgumentException if the accelerate multiplier is invalid
     */
    public static function parse(array $data, array &$warnings = []) : self{
        $multiplier = $data["accelerate-multiplier"] ?? self::DEFAULT_ACCELERATE_MULTIPLIER;
        if(!is_numeric($multiplier) || (int) $multiplier < 2){
            throw new \InvalidArgumentException("Accelerate multiplier must be greater than 1");
        }

        $delaySeconds = $data["update-delay"] ?? self::DEFAULT_UPDATE_DELAY_SECONDS;
        if(!is_numeric($delaySeconds) || $delaySeconds <= 0){
            $warnings[] = "Update delay must be greater than 0, It applied to 0.05 seconds.";
            $delaySeconds = 1 / self::TICKS_PER_SECOND;
        }

        // Round up, so a delay shorter than a tick is a tick and not 0
        $updateDelay = max(1, (int) ceil((float) $delaySeconds * self::TICKS_PER_SECOND));

        return new self((int) $multiplier, $updateDelay);
    }
}
