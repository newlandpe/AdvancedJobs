<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\item\ItemBlock;
use pocketmine\item\StringToItemParser;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/** Turns blocks, items and entities into the text names used in Jobs.yml. */
final class TargetNames{

	/** @var array<int, string>|null */
	private static ?array $blocks = null;
	/** @var array<int, string>|null */
	private static ?array $items = null;

	/** @return list<string> */
	public static function ofBlock(Block $block) : array{
		if(self::$blocks === null){
			self::$blocks = [];
			foreach(VanillaBlocks::getAll() as $name => $vanilla){
				self::$blocks[$vanilla->getTypeId()] = strtolower($name);
			}
		}
		//aliases depend on the block state (e.g. stripped_oak_log, white_wool)
		$names = StringToItemParser::getInstance()->lookupBlockAliases($block);
		if(isset(self::$blocks[$block->getTypeId()])){
			$names[] = self::$blocks[$block->getTypeId()];
		}
		return array_values(array_unique($names));
	}

	/** @return list<string> */
	public static function ofItem(Item $item) : array{
		if($item instanceof ItemBlock){
			return self::ofBlock($item->getBlock());
		}
		if(self::$items === null){
			self::$items = [];
			foreach(VanillaItems::getAll() as $name => $vanilla){
				self::$items[$vanilla->getTypeId()] = strtolower($name);
			}
		}
		$names = StringToItemParser::getInstance()->lookupAliases($item);
		if(isset(self::$items[$item->getTypeId()])){
			$names[] = self::$items[$item->getTypeId()];
		}
		return array_values(array_unique($names));
	}

	/** @return list<string> */
	public static function ofEntity(Entity $entity) : array{
		if($entity instanceof Player){
			return ["player"];
		}
		return [(string) preg_replace('/^minecraft:/', '', $entity::getNetworkTypeId())];
	}
}
