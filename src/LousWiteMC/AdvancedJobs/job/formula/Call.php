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

/** A function call. */
final class Call implements Node{

	/**
	 * @param "min"|"max"|"floor"|"ceil"|"round"|"sqrt" $function
	 * @param non-empty-list<Node> $args
	 */
	public function __construct(private string $function, private array $args){}

	public function evaluate(int $level) : float{
		$values = array_map(static fn(Node $arg) : float => $arg->evaluate($level), $this->args);
		return match($this->function){
			"min" => min(...$values),
			"max" => max(...$values),
			"floor" => floor($values[0]),
			"ceil" => ceil($values[0]),
			"round" => round($values[0]),
			"sqrt" => sqrt($values[0])
		};
	}
}
