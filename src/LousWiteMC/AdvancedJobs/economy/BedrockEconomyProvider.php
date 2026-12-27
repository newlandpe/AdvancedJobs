<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\economy;

use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use pocketmine\player\Player;

/** Asynchronous: the callback runs after the database query. */
final class BedrockEconomyProvider implements EconomyProvider{

	public function getDecimals() : int{
		return BedrockEconomy::getInstance()->getCurrency()->decimals ? 2 : 0;
	}

	public function addMoney(Player $player, float $amount, \Closure $callback) : void{
		$cents = (int) round($amount * 100);
		//if another plugin cancels the transaction, neither closure is called
		BedrockEconomyAPI::CLOSURE()->add(
			$player->getXuid(),
			$player->getName(),
			intdiv($cents, 100),
			$cents % 100,
			static fn() => $callback(true),
			static fn() => $callback(false)
		);
	}
}
