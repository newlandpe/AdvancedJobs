<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\event;

use pocketmine\event\Listener;
use pocketmine\event\PlayerJoinEvent;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\player\Player;
use LousWiteMC\AdvancedJobs\AdvancedJobs;
use pocketmine\block\{BlockTypeIds, Wood, DiamondOre, IronOre, GoldOre, EmeraldOre, RedstoneOre, CoalOre, LapisOre};

class EventListener implements Listener{

	public $plugin;

	public function __construct(AdvancedJobs $plugin){
		$this->plugin = $plugin;
	}

	public function onBreak(BlockBreakEvent $event) : void{
		$player = $event->getPlayer();
		$block = $event->getBlock();
		if($block instanceof Wood){
			$debug = $this->plugin->debug($player);
			if($debug == "true"){
				if($this->plugin->hasJob($player)){
					if($this->plugin->getJob($player) == "wood-cutter"){
						$this->plugin->addProgress($player);
					}
				}
			}
		}elseif($block instanceof DiamondOre or $block instanceof IronOre or $block instanceof GoldOre or $block instanceof EmeraldOre or $block->getTypeId() === BlockTypeIds::STONE or $block->getTypeId() === BlockTypeIds::COBBLESTONE or $block instanceof RedstoneOre or $block instanceof CoalOre or $block instanceof LapisOre){
			$debug = $this->plugin->debug($player);
			if($debug == "true"){
				if($this->plugin->hasJob($player)){
					if($this->plugin->getJob($player) == "miner"){
						$this->plugin->addProgress($player);
					}
				}
			}
		}
	}

	public function onPlace(BlockPlaceEvent $event) : void{
		$player = $event->getPlayer();
		if($this->plugin->hasJob($player)){
			$debug = $this->plugin->debug($player);
			if($debug == "true"){
				if($this->plugin->getJob($player) == "builder"){
					$this->plugin->addProgress($player);
				}
			}
		}
	}

	public function onKill(PlayerDeathEvent $event) : void{
		$entity = $event->getEntity();
		$cause = $entity->getLastDamageCause();
		if($cause instanceof EntityDamageByEntityEvent){
			$player = $cause->getDamager();
			if($player instanceof Player){
				if($this->plugin->hasJob($player)){
					if($entity instanceof Player){
						$debug = $this->plugin->debug($player);
						if($debug == "true"){
							if($this->plugin->getJob($player) == "killer"){
								$jobId = $this->plugin->getJobID($player);
								$money = (int) $this->plugin->jobs->get($jobId)["Current-Salary"];
								$player->sendPopup($this->plugin->translate($player, "messages.kill_reward", ["money" => $money]));
								$this->plugin->money->addMoney($player, $money);
							}
						}
					}
				}
			}
		}
	}
}