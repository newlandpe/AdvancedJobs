<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\economy;

use pocketmine\player\Player;

/** Adapter for one economy plugin. */
interface EconomyProvider{

	/** Digits after the decimal point that the economy can store */
	public function getDecimals() : int;

	/** @param \Closure(bool $success) : void $callback */
	public function addMoney(Player $player, float $amount, \Closure $callback) : void;
}
