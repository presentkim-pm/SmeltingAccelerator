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

use pocketmine\block\inventory\FurnaceInventory;
use pocketmine\block\tile\Furnace;
use pocketmine\event\inventory\FurnaceBurnEvent;
use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\event\Listener;
use pocketmine\event\world\ChunkLoadEvent;
use pocketmine\world\format\Chunk;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase implements Listener{

    private SmeltingAccelerator $accelerator;

    protected function onEnable() : void{
        $warnings = [];
        try{
            $settings = Settings::parse($this->getConfig()->getAll(), $warnings);
        }catch(\InvalidArgumentException $e){
            $this->getLogger()->error($e->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }
        foreach($warnings as $warning){
            $this->getLogger()->warning($warning);
        }

        $this->accelerator = new SmeltingAccelerator($this, $settings);

        $this->getServer()->getPluginManager()->registerEvents($this, $this);

        // Furnaces that were burning when the server stopped keep burning without a FurnaceBurnEvent
        foreach($this->getServer()->getWorldManager()->getWorlds() as $world){
            foreach($world->getLoadedChunks() as $chunk){
                $this->addBurningFurnaces($chunk);
            }
        }
    }

    private function addBurningFurnaces(Chunk $chunk) : void{
        foreach($chunk->getTiles() as $tile){
            if($tile instanceof Furnace && $this->accelerator->isBurning($tile)){
                $this->accelerator->addFurnace($tile);
            }
        }
    }

    public function getAccelerator() : SmeltingAccelerator{
        return $this->accelerator;
    }

    /**
     * @priority HIGHEST
     * Handling the furnace burn event to register with the accelerator
     */
    public function onFurnaceBurn(FurnaceBurnEvent $event) : void{
        $this->accelerator->addFurnace($event->getFurnace());
    }

    /**
     * @priority MONITOR
     * Handling chunk load event to register the furnaces that were burning when the chunk was saved
     */
    public function onChunkLoad(ChunkLoadEvent $event) : void{
        $this->addBurningFurnaces($event->getChunk());
    }

    /**
     * @priority HIGHEST
     * Handling inventory open event to re-register if furnace is not updated
     */
    public function onInventoryOpen(InventoryOpenEvent $event) : void{
        $inventory = $event->getInventory();
        if(!$inventory instanceof FurnaceInventory){
            return;
        }

        $pos = $inventory->getHolder();
        $tile = $pos->getWorld()->getTile($pos);
        if(!$tile instanceof Furnace){
            return;
        }

        $this->accelerator->addFurnace($tile);
    }
}
