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

use Closure;
use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\block\tile\Furnace;
use pocketmine\block\tile\Tile;
use pocketmine\crafting\FurnaceRecipe;
use pocketmine\crafting\FurnaceType;
use pocketmine\event\inventory\FurnaceBurnEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\Server;
use pocketmine\world\particle\FlameParticle;
use pocketmine\world\particle\SmokeParticle;

use function array_filter;
use function lcg_value;
use function min;

final class SmeltingAccelerator extends Task{
    /** How often the particles are shown above an accelerated furnace, in ticks (3 seconds) */
    public const int PARTICLE_INTERVAL_TICKS = 60;

    /** The distance from a furnace, in blocks, within which the players see its particles */
    public const int PARTICLE_VIEW_DISTANCE = 16;

    private int $lastTick;

    /** The ticks since the particles were shown */
    private int $particleTicks = 0;

    private bool $showParticles;

    /**
     * @var Closure
     * @phpstan-var Closure(Furnace, int) : void $accelerate
     */
    private Closure $accelerate;

    /**
     * @var Closure
     * @phpstan-var Closure(Furnace) : bool $isBurning
     */
    private Closure $isBurning;

    /**
     * @var Furnace[]
     * @phpstan-var array<string, Furnace>
     */
    private array $furnaces = [];

    /**
     * The extra cook time below a tick carried to the next update, so decimal multipliers add up
     *
     * @var float[]
     * @phpstan-var array<string, float>
     */
    private array $carriedTimes = [];

    /**
     * @var float[]
     * @phpstan-var array<string, float> keyed by the {@see FurnaceType} case names
     */
    private array $accelerateMultipliers = [];

    private int $updateDelay;

    /**
     * @var Closure
     * @phpstan-var Closure(Furnace) : bool $isSmelting
     */
    private Closure $isSmelting;

    public function __construct(
        private readonly Main $plugin,
        Settings $settings
    ){
        foreach(Settings::FURNACE_TYPE_KEYS as $type){
            $this->accelerateMultipliers[$type->name] = $settings->getAccelerateMultiplier($type);
        }
        $this->updateDelay = $settings->updateDelay;
        $this->showParticles = $settings->showParticles;

        $this->accelerate = Closure::bind( //HACK: Closure bind hack to access inaccessible members
            closure: function(Furnace $furnace, int $additionalTime) : void{
                /** @var SmeltingAccelerator $this */
                while($additionalTime > 0){
                    if($furnace->maxFuelTime <= 0){
                        $this->removeFurnace($furnace);
                        return;
                    }
                    $inv = $furnace->getInventory();
                    $raw = $inv->getSmelting();
                    $product = $inv->getResult();
                    $type = $furnace->getFurnaceType();
                    $smelt = Server::getInstance()->getCraftingManager()->getFurnaceRecipeManager($type)->match($raw);
                    $canSmelt = ($smelt instanceof FurnaceRecipe && $raw->getCount() > 0
                        && (($smelt->getResult()->canStackWith($product)
                                && $product->getCount() < $product->getMaxStackSize())
                            || $product->isNull()));

                    if($canSmelt){
                        $currentAdditionalTime = min(
                                $additionalTime,
                                $type->getCookDurationTicks() - $furnace->cookTime,
                                $furnace->remainingFuelTime
                            ) - 1;
                        if($currentAdditionalTime <= 0){
                            $currentAdditionalTime = 0;
                        }
                        $furnace->remainingFuelTime -= $currentAdditionalTime;
                        $furnace->cookTime += $currentAdditionalTime;
                        $furnace->onUpdate();

                        $additionalTime -= $currentAdditionalTime + 1;
                    }else{
                        return;
                    }
                }
            },
            newThis: $this,
            newScope: Furnace::class
        );
        $this->isBurning = Closure::bind( //HACK: Closure bind hack to access inaccessible members
            closure: static fn(Furnace $furnace) : bool => $furnace->remainingFuelTime > 0,
            newThis: null,
            newScope: Furnace::class
        );
        $this->isSmelting = Closure::bind( //HACK: Closure bind hack to access inaccessible members
            closure: static fn(Furnace $furnace) : bool => $furnace->remainingFuelTime > 0 && $furnace->cookTime > 0,
            newThis: null,
            newScope: Furnace::class
        );
    }

    /** Returns how many times faster the furnace type smelts, 1 means not accelerated */
    /** Returns whether the furnace has fuel burning, so it smelts without a new {@see FurnaceBurnEvent} */
    public function isBurning(Furnace $furnace) : bool{
        return ($this->isBurning)($furnace);
    }

    public function getAccelerateMultiplier(FurnaceType $type = FurnaceType::FURNACE) : float{
        return $this->accelerateMultipliers[$type->name] ?? 1.0;
    }

    public function isShowingParticles() : bool{
        return $this->showParticles;
    }

    public function setShowParticles(bool $showParticles) : void{
        $this->showParticles = $showParticles;
    }

    public function getUpdateDelay() : int{
        return $this->updateDelay;
    }

    /**
     * Sets how many times faster the furnace type smelts, 1 means not accelerated
     *
     * @param FurnaceType|null $type null to set every furnace type
     */
    public function setAccelerateMultiplier(float $accelerateMultiplier, ?FurnaceType $type = null) : void{
        if($accelerateMultiplier < 1){
            throw new InvalidArgumentException("Accelerate multiplier must be at least 1");
        }
        if($type === null){
            foreach($this->accelerateMultipliers as $name => $_){
                $this->accelerateMultipliers[$name] = $accelerateMultiplier;
            }
            return;
        }
        $this->accelerateMultipliers[$type->name] = $accelerateMultiplier;
    }

    public function setUpdateDelay(int $updateDelay) : void{
        if($this->updateDelay === $updateDelay){
            return;
        }
        if($updateDelay < 1){
            throw new InvalidArgumentException("Update delay must be at least 1 tick");
        }
        $wasScheduled = $this->isScheduled();
        $this->stopSchedule();
        $this->updateDelay = $updateDelay;
        if($wasScheduled){
            $this->startSchedule(); // Restart with the new delay
        }
    }

    public function addFurnace(Furnace $furnace) : void{
        $this->furnaces[self::hashBlockPos($furnace)] = $furnace;

        if(!$this->isScheduled()){
            $this->startSchedule();
        }
    }

    public function removeFurnace(Furnace $furnace) : void{
        $hash = self::hashBlockPos($furnace);
        unset($this->furnaces[$hash], $this->carriedTimes[$hash]);

        if($this->furnaces === []){
            $this->stopSchedule();
        }
    }

    public function isScheduled() : bool{
        return $this->getHandler() !== null;
    }

    public function startSchedule() : void{
        $this->lastTick = Server::getInstance()->getTick();
        $this->plugin->getScheduler()->scheduleRepeatingTask($this, $this->updateDelay);
    }

    public function stopSchedule() : void{
        $this->getHandler()?->cancel();
    }

    public function onRun() : void{
        $currentTick = Server::getInstance()->getTick();
        $elapsedTicks = $currentTick - $this->lastTick;
        $this->lastTick = $currentTick;

        $showParticles = false;
        if($this->showParticles){
            $this->particleTicks += $elapsedTicks;
            if($this->particleTicks >= self::PARTICLE_INTERVAL_TICKS){
                $this->particleTicks = 0;
                $showParticles = true;
            }
        }

        foreach($this->furnaces as $hash => $furnace){
            if($furnace->isClosed()){
                $this->removeFurnace($furnace);
                continue;
            }
            $multiplier = $this->accelerateMultipliers[$furnace->getFurnaceType()->name] ?? 1.0;
            if($multiplier <= 1){
                $this->removeFurnace($furnace); // Not accelerated, no need to track it
                continue;
            }
            $additionalCookTime = $elapsedTicks * ($multiplier - 1) + ($this->carriedTimes[$hash] ?? 0.0);
            $wholeTicks = (int) floor($additionalCookTime);
            $this->carriedTimes[$hash] = $additionalCookTime - $wholeTicks;
            if($wholeTicks > 0){
                ($this->accelerate)($furnace, $wholeTicks);
            }
            if($showParticles && !$furnace->isClosed() && ($this->isSmelting)($furnace)){
                $this->showParticles($furnace);
            }
        }
    }

    /** Shows a small flame and smoke above the furnace to the players near it */
    private function showParticles(Furnace $furnace) : void{
        $position = $furnace->getPosition();
        $world = $position->getWorld();
        $center = new Vector3($position->getFloorX() + 0.5, $position->getFloorY() + 1.1, $position->getFloorZ() + 0.5);

        $viewers = array_filter(
            $world->getPlayers(),
            static fn(Player $player) : bool => $player->getPosition()->distanceSquared($center)
                <= self::PARTICLE_VIEW_DISTANCE * self::PARTICLE_VIEW_DISTANCE
        );
        if($viewers === []){
            return;
        }

        $world->addParticle($center->add((lcg_value() - 0.5) * 0.5, 0, (lcg_value() - 0.5) * 0.5), new FlameParticle(), $viewers);
        $world->addParticle($center->add((lcg_value() - 0.5) * 0.5, 0.2, (lcg_value() - 0.5) * 0.5), new SmokeParticle(), $viewers);
    }

    public static function hashBlockPos(Block|Tile $obj) : string{
        $pos = $obj->getPosition();
        return $pos->getFloorX() . ":" . $pos->getFloorY() . ":" . $pos->getFloorZ() . ":" . $pos->getWorld()
                                                                                                 ->getFolderName();
    }
}
