<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\command;

use LousWiteMC\AdvancedJobs\AdvancedJobs;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class JobCommand extends Command implements PluginOwned{

	public function __construct(private AdvancedJobs $plugin){
		parent::__construct("job", "Open the Jobs Manager form", "/job");
		$this->setPermission("advancedjobs.command.job");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
		if(!$sender instanceof Player){
			$sender->sendMessage($this->plugin->translate($sender, "messages.command_only_for_players"));
			return true;
		}
		$this->plugin->sendJobList($sender);
		return true;
	}

	public function getOwningPlugin() : AdvancedJobs{
		return $this->plugin;
	}
}
