<?php

/*
 *
 *     _       _                               _     _       _
 *    / \   __| |_   ____ _ _ __   ___ ___  __| |   | | ___ | |__  ___
 *   / _ \ / _` \ \ / / _` | '_ \ / __/ _ \/ _` |_  | |/ _ \| '_ \/ __|
 *  / ___ \ (_| |\ V / (_| | | | | (_|  __/ (_| | |_| | (_) | |_) \__ \
 * /_/   \_\__,_| \_/ \__,_|_| |_|\___\___|\__,_|\___/ \___/|_.__/|___/
 *
 * This program is free software: you can redistribute and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @author LousWiteMC
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\listener;

use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\Main;
use pocketmine\block\Block;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\EventPriority;
use pocketmine\event\inventory\CraftItemEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemConsumeEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\player\Player;

/** Connects the triggers named in jobs.yml to server events. */
final class EventListener{

	/** @var array<string, true> */
	private array $registered = [];

	public function __construct(private Main $plugin, private JobService $service){}

	public function register(string $trigger) : void{
		if(isset($this->registered[$trigger])){
			return;
		}
		if(ExternalTriggers::has($trigger)){
			//fired by another plugin through AdvancedJobsAPI::trigger(), no core event to listen to
			$this->registered[$trigger] = true;
			return;
		}
		[$event, $handler] = match($trigger){
			"block-break" => [BlockBreakEvent::class, function(BlockBreakEvent $e) : void{
				$this->block($e->getPlayer(), "block-break", $e->getBlock());
			}],
			"block-place" => [BlockPlaceEvent::class, function(BlockPlaceEvent $e) : void{
				foreach($e->getTransaction()->getBlocks() as [, , , $block]){
					$this->block($e->getPlayer(), "block-place", $block);
					break; //doors and beds are one action
				}
			}],
			"interact" => [PlayerInteractEvent::class, function(PlayerInteractEvent $e) : void{
				if($e->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK){
					$this->block($e->getPlayer(), "interact", $e->getBlock());
				}
			}],
			"item-use" => [PlayerItemUseEvent::class, function(PlayerItemUseEvent $e) : void{
				$this->service->handleTrigger($e->getPlayer(), "item-use", TargetNames::ofItem($e->getItem()));
			}],
			"consume" => [PlayerItemConsumeEvent::class, function(PlayerItemConsumeEvent $e) : void{
				$this->service->handleTrigger($e->getPlayer(), "consume", TargetNames::ofItem($e->getItem()));
			}],
			"craft" => [CraftItemEvent::class, function(CraftItemEvent $e) : void{
				$names = [];
				foreach($e->getOutputs() as $item){
					array_push($names, ...TargetNames::ofItem($item));
				}
				$this->service->handleTrigger($e->getPlayer(), "craft", $names);
			}],
			//also receives PlayerDeathEvent, which is a subclass
			"kill" => [EntityDeathEvent::class, function(EntityDeathEvent $e) : void{
				$victim = $e->getEntity();
				$cause = $victim->getLastDamageCause();
				if($cause instanceof EntityDamageByEntityEvent){
					$killer = $cause->getDamager();
					if($killer instanceof Player && $killer !== $victim){
						$this->service->handleTrigger($killer, "kill", TargetNames::ofEntity($victim));
					}
				}
			}],
			default => throw new \InvalidArgumentException("Unknown trigger '$trigger'")
		};
		$this->plugin->getServer()->getPluginManager()->registerEvent($event, $handler, EventPriority::MONITOR, $this->plugin);
		$this->registered[$trigger] = true;
	}

	private function block(Player $player, string $trigger, Block $block) : void{
		//blocks without growth stages always count as ripe
		$ripe = !method_exists($block, "getAge") || !method_exists($block, "getMaxAge") || $block->getAge() >= $block->getMaxAge();
		$this->service->handleTrigger($player, $trigger, TargetNames::ofBlock($block), $ripe);
	}
}
