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

namespace LousWiteMC\AdvancedJobs\form;

use jojoe77777\FormAPI\SimpleForm;

/** The image of a form button: a resource-pack path, an HTTP(S) URL, or nothing. */
final class ButtonIcon{

	public const NONE = -1;
	public const PATH = 0;
	public const URL = 1;

	private function __construct(private string $value){}

	public static function fromString(string $value) : self{
		return new self(trim($value));
	}

	public function isEmpty() : bool{
		return $this->value === "";
	}

	public function addButton(SimpleForm $form, string $text, string $label) : void{
		$form->addButton($text, $this->formApiType(), $this->data(), $label);
	}

	public function formApiType() : int{
		if($this->isEmpty()){
			return self::NONE;
		}
		return preg_match('#^https?://#i', $this->value) === 1 ? self::URL : self::PATH;
	}

	public function data() : string{
		return $this->value;
	}

	/** @return array{type: "path"|"url", data: string}|null */
	public function toFormImage() : ?array{
		if($this->isEmpty()){
			return null;
		}
		return [
			"type" => $this->formApiType() === self::URL ? "url" : "path",
			"data" => $this->value
		];
	}
}
