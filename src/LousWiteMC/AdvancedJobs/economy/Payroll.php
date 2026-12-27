<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\economy;

use pocketmine\player\Player;

/** Pays through a provider and carries over fractions that it cannot store. */
final class Payroll{

	/** @var array<string, float> */
	private array $carry = [];

	public function __construct(private EconomyProvider $provider){}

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
