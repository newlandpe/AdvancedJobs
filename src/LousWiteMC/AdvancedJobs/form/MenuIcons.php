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

/** Icons of the buttons that are not tied to a job. */
final class MenuIcons{

	private function __construct(
		public readonly ButtonIcon $join,
		public readonly ButtonIcon $quit,
		public readonly ButtonIcon $back,
		public readonly ButtonIcon $active
	){}

	/** @param mixed $config the "button-icons" section of config.yml */
	public static function fromConfig(mixed $config) : self{
		$config = is_array($config) ? $config : [];
		return new self(
			ButtonIcon::fromString(is_string($config["join"] ?? null) ? $config["join"] : "textures/newland/icons/user_add"),
			ButtonIcon::fromString(is_string($config["quit"] ?? null) ? $config["quit"] : "textures/newland/icons/user_remove"),
			ButtonIcon::fromString(is_string($config["back"] ?? null) ? $config["back"] : "textures/newland/icons/back"),
			ButtonIcon::fromString(is_string($config["active"] ?? null) ? $config["active"] : "")
		);
	}
}
