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

/**
 * Safe parser for config formulas such as "500 + level * 250" (no eval()).
 * Supports + - * / % ^, parentheses, "level" and min, max, floor, ceil, round, sqrt.
 */
final class Formula{

	/** @var list<string> */
	private array $tokens = [];
	private int $pos = 0;

	private function __construct(){}

	/**
	 * A number is a constant, a list holds one value per level (the last one repeats),
	 * a string is a formula.
	 */
	public static function parse(mixed $spec) : Node{
		if(is_int($spec) || is_float($spec)){
			return new Constant((float) $spec);
		}
		if(is_array($spec) && $spec !== []){
			return new PerLevel(array_map(self::parse(...), array_values($spec)));
		}
		if(is_string($spec)){
			return (new self())->run($spec);
		}
		throw new \InvalidArgumentException("Expected a number, a list or a formula");
	}

	private function run(string $source) : Node{
		/*
		 *    +----------------------------------------------- integer or decimal: 2, 2.5
		 *    |              +-------------------------------- leading dot: .5
		 *    |              |     +-------------------------- exponent (optional): e3, e-2
		 *    |              |     |               +---------- word: level, min
		 *    |              |     |               |      +--- any other non-space char
		 *    |              |     |               |      |
		 * (?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?|[a-z]+|\S
		 */
		preg_match_all('/(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?|[a-z]+|\S/u', strtolower($source), $matches);
		$this->tokens = $matches[0];
		$root = $this->sum();
		if($this->pos !== count($this->tokens) ){
			throw new \InvalidArgumentException("Invalid formula: " . $source);
		}
		return $root;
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

	private function sum() : Node{
		$node = $this->product();
		while(true){
			if($this->eat("+")){
				$node = new Binary("+", $node, $this->product());
			}elseif($this->eat("-")){
				$node = new Binary("-", $node, $this->product());
			}else{
				return $node;
			}
		}
	}

	private function product() : Node{
		$node = $this->unary();
		while(true){
			if($this->eat("*")){
				$node = new Binary("*", $node, $this->unary());
			}elseif($this->eat("/")){
				$node = new Binary("/", $node, $this->unary());
			}elseif($this->eat("%")){
				$node = new Binary("%", $node, $this->unary());
			}elseif($this->isImplicitProduct()){
				$node = new Binary("*", $node, $this->unary());
			}else{
				return $node;
			}
		}
	}

	/** A number directly before a name or "(" is multiplied by it: "2level", "3(level + 1)". */
	private function isImplicitProduct() : bool{
		$next = $this->tokens[$this->pos] ?? "";
		return is_numeric($this->tokens[$this->pos - 1]) && ($next === "(" || ctype_alpha($next));
	}

	private function unary() : Node{
		if($this->eat("-")){
			return new Binary("*", new Constant(-1.0), $this->unary());
		}
		$node = $this->atom();
		return $this->eat("^") ? new Binary("^", $node, $this->unary()) : $node;
	}

	private function atom() : Node{
		if($this->eat("(")){
			$node = $this->sum();
			$this->expect(")");
			return $node;
		}
		$token = $this->tokens[$this->pos++] ?? "";
		if(is_numeric($token)){
			return new Constant((float) $token);
		}
		if($token === "level"){
			return new Level();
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
			return new Call($token, $args);
		}
		if(count($args) !== 1){
			throw new \InvalidArgumentException("$token() takes one argument");
		}
		return new Call($token, $args);
	}
}
