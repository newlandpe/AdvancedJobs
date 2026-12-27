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

namespace LousWiteMC\AdvancedJobs\command;

use LousWiteMC\AdvancedJobs\form\JobForms;
use LousWiteMC\AdvancedJobs\Main;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class JobCommand extends Command implements PluginOwned{

	public function __construct(
		private Main $plugin,
		private JobForms $forms,
		private PluginTranslator $translator
	){
		parent::__construct("job", "Open the Jobs Manager form", "/job");
		$this->setPermission("advancedjobs.command.job");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
		if(!$sender instanceof Player){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}
		$this->forms->sendJobList($sender);
		return true;
	}

	public function getOwningPlugin() : Main{
		return $this->plugin;
	}
}
