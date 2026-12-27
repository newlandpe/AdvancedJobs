<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs;

use pocketmine\block\Block;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\Event;
use pocketmine\event\EventPriority;
use pocketmine\event\inventory\CraftItemEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemConsumeEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;

/** Connects the triggers named in Jobs.yml to server events. */
final class EventListener{

	/** @var array<string, true> */
	private array $registered = [];

	public function __construct(private AdvancedJobs $plugin){}

	public function register(string $trigger) : void{
		if(isset($this->registered[$trigger])){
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
				$this->plugin->handleTrigger($e->getPlayer(), "item-use", TargetNames::ofItem($e->getItem()));
			}],
			"consume" => [PlayerItemConsumeEvent::class, function(PlayerItemConsumeEvent $e) : void{
				$this->plugin->handleTrigger($e->getPlayer(), "consume", TargetNames::ofItem($e->getItem()));
			}],
			"craft" => [CraftItemEvent::class, function(CraftItemEvent $e) : void{
				$names = [];
				foreach($e->getOutputs() as $item){
					array_push($names, ...TargetNames::ofItem($item));
				}
				$this->plugin->handleTrigger($e->getPlayer(), "craft", $names);
			}],
			//also receives PlayerDeathEvent, which is a subclass
			"kill" => [EntityDeathEvent::class, function(EntityDeathEvent $e) : void{
				$victim = $e->getEntity();
				$cause = $victim->getLastDamageCause();
				if($cause instanceof EntityDamageByEntityEvent){
					$killer = $cause->getDamager();
					if($killer instanceof Player && $killer !== $victim){
						$this->plugin->handleTrigger($killer, "kill", TargetNames::ofEntity($victim));
					}
				}
			}],
			default => [$trigger, $this->custom($trigger)]
		};
		//throws for events that cannot be listened to
		/** @var class-string<Event> $event */
		$this->plugin->getServer()->getPluginManager()->registerEvent($event, $handler, EventPriority::MONITOR, $this->plugin);
		$this->registered[$trigger] = true;
	}

	/** Handler for an event class named in Jobs.yml, e.g. pocketmine\event\player\PlayerJumpEvent */
	private function custom(string $class) : \Closure{
		if(!is_subclass_of($class, Event::class) || !method_exists($class, "getPlayer")){
			throw new \InvalidArgumentException("Unknown trigger '$class': expected a built-in name or an event class with getPlayer()");
		}
		return function(Event $e) use ($class) : void{
			$player = [$e, "getPlayer"];
			if(!is_callable($player) || !(($player = $player()) instanceof Player)){
				return;
			}
			$block = [$e, "getBlock"];
			$item = [$e, "getItem"];
			if(is_callable($block) && ($value = $block()) instanceof Block){
				$this->block($player, $class, $value);
			}elseif(is_callable($item) && ($value = $item()) instanceof Item){
				$this->plugin->handleTrigger($player, $class, TargetNames::ofItem($value));
			}else{
				$this->plugin->handleTrigger($player, $class, []);
			}
		};
	}

	private function block(Player $player, string $trigger, Block $block) : void{
		//blocks without growth stages always count as ripe
		$ripe = !method_exists($block, "getAge") || !method_exists($block, "getMaxAge") || $block->getAge() >= $block->getMaxAge();
		$this->plugin->handleTrigger($player, $trigger, TargetNames::ofBlock($block), $ripe);
	}
}
