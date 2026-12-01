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

use pocketmine\crafting\FurnaceType;

/**
 * Validated settings of the accelerator, parsed from the plugin config
 */
final readonly class Settings{

    public const DEFAULT_ACCELERATE_MULTIPLIER = 2.0;
    public const DEFAULT_UPDATE_DELAY_SECONDS = 0.25;

    /** The config keys of the furnace types that can be accelerated */
    public const FURNACE_TYPE_KEYS = [
        "furnace" => FurnaceType::FURNACE,
        "blast-furnace" => FurnaceType::BLAST_FURNACE,
        "smoker" => FurnaceType::SMOKER
    ];

    private const TICKS_PER_SECOND = 20;

    /**
     * @param array<string, float> $accelerateMultipliers how many times faster each furnace type smelts, at least 1,
     *                                                    keyed by the keys of {@see self::FURNACE_TYPE_KEYS}
     * @param int                  $updateDelay           the update delay in ticks, at least 1
     */
    public function __construct(
        public array $accelerateMultipliers,
        public int $updateDelay
    ){}

    /** Returns the multiplier of the furnace type, 1 (not accelerated) for the types without one */
    public function getAccelerateMultiplier(FurnaceType $type) : float{
        $key = array_search($type, self::FURNACE_TYPE_KEYS, true);
        return $key === false ? 1.0 : $this->accelerateMultipliers[$key] ?? 1.0;
    }

    /**
     * Parse the settings from the config data.
     *
     * @param array<string, mixed> $data
     * @param string[]             $warnings Output: the warnings about the values that were corrected
     *
     * @throws \InvalidArgumentException if an accelerate multiplier is invalid
     */
    public static function parse(array $data, array &$warnings = []) : self{
        $multiplierData = $data["accelerate-multiplier"] ?? self::DEFAULT_ACCELERATE_MULTIPLIER;
        $multipliers = [];
        foreach(self::FURNACE_TYPE_KEYS as $key => $_){
            // A single number applies to every furnace type, like in 2.0.0 and before
            $multiplier = is_array($multiplierData)
                ? $multiplierData[$key] ?? self::DEFAULT_ACCELERATE_MULTIPLIER
                : $multiplierData;
            if(!is_numeric($multiplier) || (float) $multiplier < 1){
                throw new \InvalidArgumentException("Accelerate multiplier of $key must be a number of at least 1");
            }
            $multipliers[$key] = (float) $multiplier;
        }

        $delaySeconds = $data["update-delay"] ?? self::DEFAULT_UPDATE_DELAY_SECONDS;
        if(!is_numeric($delaySeconds) || $delaySeconds <= 0){
            $warnings[] = "Update delay must be greater than 0, It applied to 0.05 seconds.";
            $delaySeconds = 1 / self::TICKS_PER_SECOND;
        }

        // Round up, so a delay shorter than a tick is a tick and not 0
        $updateDelay = max(1, (int) ceil((float) $delaySeconds * self::TICKS_PER_SECOND));

        return new self($multipliers, $updateDelay);
    }
}
