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
