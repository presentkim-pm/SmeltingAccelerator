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

use kim\present\configreader\ConfigReader;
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

    /**
     * @param array<string, float> $accelerateMultipliers how many times faster each furnace type smelts, at least 1,
     *                                                    keyed by the keys of {@see self::FURNACE_TYPE_KEYS}
     * @param int                  $updateDelay           the update delay in ticks, at least 1
     * @param bool                 $showParticles         whether the accelerated furnaces that are smelting show particles
     */
    public function __construct(
        public array $accelerateMultipliers,
        public int $updateDelay,
        public bool $showParticles = true
    ){}

    /** Returns the multiplier of the furnace type, 1 (not accelerated) for the types without one */
    public function getAccelerateMultiplier(FurnaceType $type) : float{
        $key = array_search($type, self::FURNACE_TYPE_KEYS, true);
        return $key === false ? 1.0 : $this->accelerateMultipliers[$key] ?? 1.0;
    }

    /**
     * Parse the settings from the config. Invalid values are corrected and reported as warnings of the reader.
     */
    public static function parse(ConfigReader $reader) : self{
        $multipliers = [];
        if(is_array($reader->get("accelerate-multiplier"))){
            $section = $reader->section("accelerate-multiplier");
            foreach(self::FURNACE_TYPE_KEYS as $key => $_){
                $multipliers[$key] = $section->float($key, self::DEFAULT_ACCELERATE_MULTIPLIER, 1.0);
            }
        }else{
            // A single number applies to every furnace type, like in 2.0.0 and before
            $multiplier = $reader->float("accelerate-multiplier", self::DEFAULT_ACCELERATE_MULTIPLIER, 1.0);
            foreach(self::FURNACE_TYPE_KEYS as $key => $_){
                $multipliers[$key] = $multiplier;
            }
        }

        // Round up, so a delay shorter than a tick is a tick and not 0
        $updateDelay = $reader->ticks("update-delay", self::DEFAULT_UPDATE_DELAY_SECONDS, 1);

        return new self($multipliers, $updateDelay, $reader->bool("show-particles", true));
    }
}
