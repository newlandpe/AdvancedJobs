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

/** The image of a form button: a resource pack path, a URL or nothing. */
final class ButtonIcon{

	private function __construct(
		private int $type,
		private string $data
	){}

	public static function fromString(string $value) : self{
		if($value === ""){
			return new self(-1, "");
		}
		$isUrl = preg_match('#^https?://#i', $value) === 1;
		return new self($isUrl ? SimpleForm::IMAGE_TYPE_URL : SimpleForm::IMAGE_TYPE_PATH, $value);
	}

	public function isEmpty() : bool{
		return $this->type === -1;
	}

	public function addButton(SimpleForm $form, string $text, string $label) : void{
		$form->addButton($text, $this->type, $this->data, $label);
	}
}
