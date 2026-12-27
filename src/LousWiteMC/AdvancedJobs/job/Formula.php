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

namespace LousWiteMC\AdvancedJobs\job;

/**
 * Safe evaluator for config formulas such as "500 + level * 250" (no eval()).
 * Supports + - * / % ^, parentheses, "level" and min, max, floor, ceil, round, sqrt.
 */
final class Formula{

	/** @var list<string> */
	private array $tokens = [];
	private int $pos = 0;

	private function __construct(private int $level){}

	/**
	 * A number is a constant, a list holds one value per level (the last one repeats),
	 * a string is a formula.
	 */
	public static function value(mixed $spec, int $level) : float{
		if(is_int($spec) || is_float($spec)){
			return (float) $spec;
		}
		if(is_array($spec) && $spec !== []){
			$list = array_values($spec);
			return self::value($list[min($level, count($list) - 1)], $level);
		}
		if(is_string($spec)){
			return (new self($level))->run($spec);
		}
		throw new \InvalidArgumentException("Expected a number, a list or a formula");
	}

	private function run(string $source) : float{
		preg_match_all('/\d+(?:\.\d+)?|[a-z]+|\S/', strtolower($source), $matches);
		$this->tokens = $matches[0];
		$result = $this->sum();
		if($this->pos !== count($this->tokens) || !is_finite($result)){
			throw new \InvalidArgumentException("Invalid formula: " . $source);
		}
		return $result;
	}

	private function eat(string $token) : bool{
		if(($this->tokens[$this->pos] ?? null) !== $token){
			return false;
		}
		$this->pos++;
		return true;
	}

	private function expect(string $token) : void{
		if(!$this->eat($token)){
			throw new \InvalidArgumentException("Expected '$token' in formula");
		}
	}

	private function sum() : float{
		$value = $this->product();
		while(true){
			if($this->eat("+")){
				$value += $this->product();
			}elseif($this->eat("-")){
				$value -= $this->product();
			}else{
				return $value;
			}
		}
	}

	private function product() : float{
		$value = $this->unary();
		while(true){
			if($this->eat("*")){
				$value *= $this->unary();
			}elseif($this->eat("/")){
				$value /= $this->divisor();
			}elseif($this->eat("%")){
				$value = fmod($value, $this->divisor());
			}else{
				return $value;
			}
		}
	}

	private function divisor() : float{
		$value = $this->unary();
		if($value === 0.0){
			throw new \InvalidArgumentException("Division by zero in formula");
		}
		return $value;
	}

	private function unary() : float{
		if($this->eat("-")){
			return -$this->unary();
		}
		$value = $this->atom();
		return $this->eat("^") ? $value ** $this->unary() : $value;
	}

	private function atom() : float{
		if($this->eat("(")){
			$value = $this->sum();
			$this->expect(")");
			return $value;
		}
		$token = $this->tokens[$this->pos++] ?? "";
		if(is_numeric($token)){
			return (float) $token;
		}
		if($token === "level"){
			return (float) $this->level;
		}
		if(!in_array($token, ["min", "max", "floor", "ceil", "round", "sqrt"], true)){
			throw new \InvalidArgumentException("Unknown token '$token' in formula");
		}
		$this->expect("(");
		$args = [$this->sum()];
		while($this->eat(",")){
			$args[] = $this->sum();
		}
		$this->expect(")");
		if($token === "min" || $token === "max"){
			if(count($args) < 2){
				throw new \InvalidArgumentException("$token() needs at least two arguments");
			}
			return (float) $token(...$args);
		}
		if(count($args) !== 1){
			throw new \InvalidArgumentException("$token() takes one argument");
		}
		return (float) $token($args[0]);
	}
}
