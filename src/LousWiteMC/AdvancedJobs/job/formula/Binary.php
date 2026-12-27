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

namespace LousWiteMC\AdvancedJobs\job\formula;

/** An operator with two operands. */
final class Binary implements Node{

	/** @param "+"|"-"|"*"|"/"|"%"|"^" $operator */
	public function __construct(private string $operator, private Node $left, private Node $right){}

	public function evaluate(int $level) : float{
		$left = $this->left->evaluate($level);
		$right = $this->right->evaluate($level);
		if($right === 0.0 && ($this->operator === "/" || $this->operator === "%")){
			throw new \InvalidArgumentException("Division by zero in formula");
		}
		return match($this->operator){
			"+" => $left + $right,
			"-" => $left - $right,
			"*" => $left * $right,
			"/" => $left / $right,
			"%" => fmod($left, $right),
			"^" => $left ** $right
		};
	}
}
