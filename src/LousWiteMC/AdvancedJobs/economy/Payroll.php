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

use pocketmine\player\Player;

/** Pays through a provider and carries over fractions that it cannot store. */
final class Payroll{

	/** @var array<string, float> */
	private array $carry = [];

	public function __construct(private EconomyProvider $provider){}

	public function setProvider(EconomyProvider $provider) : void{
		$this->provider = $provider;
	}

	/** @param \Closure(bool $success, float $paid) : void $done */
	public function pay(Player $player, float $amount, \Closure $done) : void{
		$name = strtolower($player->getName());
		$scale = 10 ** $this->provider->getDecimals();
		$total = ($this->carry[$name] ?? 0.0) + $amount;
		$paid = floor(round($total * $scale, 6)) / $scale;
		$this->carry[$name] = $total - $paid;
		if($paid <= 0){
			$done(true, 0.0);
			return;
		}
		$this->provider->addMoney($player, $paid, function(bool $success) use ($name, $amount, $paid, $done) : void{
			if(!$success){
				$this->carry[$name] = max(0.0, $this->carry[$name] + $paid - $amount);
			}
			$done($success, $paid);
		});
	}
}
