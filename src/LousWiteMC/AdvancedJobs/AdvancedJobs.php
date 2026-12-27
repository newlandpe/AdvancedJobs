<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs;

use Newlandpe\Language\PluginTranslator;
use pocketmine\plugin\PluginBase;
use pocketmine\Server;
use pocketmine\player\Player;
use LousWiteMC\AdvancedJobs\event\EventListener;
use pocketmine\utils\Config;
use pocketmine\command\{CommandSender, Command, ConsoleCommandSender};
use jojoe77777\FormAPI\{ModalForm, SimpleForm, CustomForm};

class AdvancedJobs extends PluginBase{

	public $data;
	public $jobs;
	private PluginTranslator $translator;
	public $money;
	public $st;

	public function onEnable() : void{
		$this->getServer()->getPluginManager()->registerEvents(new EventListener($this), $this);
		$this->load();
	}

	public function load() : void{
		$this->data = new Config($this->getDataFolder() . "PlayerData.yml", Config::YAML);
		$this->saveResource("Jobs.yml");
		$this->saveResource("Settings.yml");
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");
		$this->saveResource("languages/ru_RU.yml");
		$this->jobs = new Config($this->getDataFolder() . "Jobs.yml", Config::YAML);
		$this->st = new Config($this->getDataFolder() . "Settings.yml", Config::YAML);
		$this->translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->st->get("language", "en_US")
		);
		$this->money = $this->getServer()->getPluginManager()->getPlugin("EconomyAPI");
	}

	public function translate(?CommandSender $sender, string $key, array $args = []) : string{
		return $this->translator->translateFor($sender, $key, $args);
	}

	private function getJobText(int $jobID, string $field, ?Player $player) : string{
		$key = "jobs." . $jobID . "." . strtolower($field);
		foreach([$player?->getLocale(), $this->translator->getDefaultLocale()] as $locale){
			if($locale !== null && $this->translator->hasTranslation($locale, $key)){
				return $this->translator->translate($locale, $key);
			}
		}
		return (string) ($this->jobs->get($jobID)[$field] ?? $this->getJobType($jobID));
	}

	public function debug(Player $player) : string{
		$level = $player->getWorld()->getDisplayName();
		$debuglevel = array($this->st->get("Debug-Worlds"));
		foreach($debuglevel as $dblv){
			if(!(in_array($level, $dblv))){
				return "true";
			}
			return "false";
		}
	}

	public function joinJob(Player $player, int $idJob) : void{
		$name = strtolower($player->getName());
		$jobName = $this->getJobName($idJob);
		$jobSalary = $this->jobs->get($idJob)["Current-Salary"];
		if($this->getJobType($idJob) == "killer"){
			$this->data->set($name, ["JobID" => "{$idJob}", "JobName" => "{$jobName}", "Progress" => 0, "Default-Next-Progress" => 0, "Salary" => $jobSalary]);
			$this->data->save();
		}else{
			$this->data->set($name, ["JobID" => "{$idJob}", "JobName" => "{$jobName}", "Progress" => 0, "Default-Next-Progress" => 1, "Salary" => $jobSalary]);
			$this->data->save();
		}
	}

	public function getJobName(int $idJob, ?Player $player = null) : string{
		return $this->getJobText($idJob, "Name", $player);
	}

	public function getJobID(Player $player) : ?int{
		$name = strtolower($player->getName());
		if($this->data->exists($name)){
			return (int) $this->data->get($name)["JobID"];
		}else{
			return null;
		}
	}

	public function getJobType(int $jobID){
		return $this->jobs->get($jobID)["Job-Type"];
	}

	public function getJobInformation(int $jobID, ?Player $player = null) : string{
		return $this->getJobText($jobID, "Information", $player);
	}

	public function hasJob(Player $player){
		return $this->data->exists(strtolower($player->getName()));
	}

	public function getJob(Player $player){
		$name = strtolower($player->getName());
		$jobID = $this->getJobID($player);
		return $this->getJobType($jobID);
	}

	public function outJob(Player $player){
		$name = strtolower($player->getName());
		$this->data->remove($name);
		$this->data->save();
	}

	public function getDefaultNextProgress(Player $player){
		$name = strtolower($player->getName());
		return $this->data->get($name)["Default-Next-Progress"];
	}

	public function setNextDefaultProgress(Player $player, int $progress){
		$money = $this->getSalary($player);
		$name = strtolower($player->getName());
		$this->data->set($name, ["JobID" => $this->getJobID($player), "JobName" => $this->getJobName($this->getJobID($player)), "Progress" => $this->getProgress($player), "Default-Next-Progress" => $progress, "Salary" => $money]);
		$this->data->save();
	}

	public function setProgress(Player $player, int $progress){
		$money = $this->getSalary($player);
		$name = strtolower($player->getName());
		$this->data->set($name, ["JobID" => $this->getJobID($player), "JobName" => $this->getJobName($this->getJobID($player)), "Progress" => $progress, "Default-Next-Progress" => $this->getDefaultNextProgress($player), "Salary" => $money]);
		$this->data->save();
	}

	public function setNextProgress(Player $player, int $progress){
		$money = $this->getSalary($player);
		$name = strtolower($player->getName());
		$this->data->set($name, ["JobID" => $this->getJobID($player), "JobName" => $this->getJobName($this->getJobID($player)), "Progress" => $this->getProgress($player), "Default-Next-Progress" => $progress, "Salary" => $money]);
		$this->data->save();
	}

	public function getProgress(Player $player){
		$name = strtolower($player->getName());
		return $this->data->get($name)["Progress"];
	}

	public function getSalary(Player $player) : int{
		$name = strtolower($player->getName());
		return (int) $this->data->get($name)["Salary"];
	}

	public function setSalary(Player $player, int $money){
		$name = strtolower($player->getName());
		$this->data->set($name, ["JobID" => $this->getJobID($player), "JobName" => $this->getJobName($this->getJobID($player)), "Progress" => $this->getProgress($player), "Default-Next-Progress" => $this->getDefaultNextProgress($player), "Salary" => $money]);
		$this->data->save();
	}

	public function getNextProgress(Player $player){
		$name = strtolower($player->getName());
		$jobID = $this->getJobID($player);
		$jobType = $this->getJobType($jobID);
		$jobProgress = $this->getDefaultNextProgress($player);
		if($jobType == "killer"){
			return $jobProgress * 3;
		}elseif($jobType == "wood-cutter"){
			return $jobProgress * 4;
		}elseif($jobType == "miner"){
			return $jobProgress * 4;
		}elseif($jobType == "builder"){
			return $jobProgress * 4;
		}
	}

	public function addProgress(Player $player){
		$this->setProgress($player, $this->getProgress($player) + 1);
		$jobProgress = $this->getProgress($player);
		$jobNextProgress = $this->getNextProgress($player);
		$popup = $this->translate($player, "messages.work_progress", ["progress" => $jobProgress, "next_progress" => $jobNextProgress]);
		$player->sendPopup($popup);
		$jobID = $this->getJobID($player);
		if($jobProgress >= $jobNextProgress){
			$this->doneJob($player, $jobID);
		}
	}

	public function doneJob(Player $player, int $jobID){
		$name = strtolower($player->getName());
		$moresalary = $this->jobs->get($jobID)["More-Money-Per-Level"];
		$jobSalary = $this->data->get($name)["Salary"];
		$nextSalary = $moresalary + $jobSalary;
		$this->setProgress($player, 0);
		$this->setSalary($player, $nextSalary);
		$this->setNextDefaultProgress($player, $this->getDefaultNextProgress($player) + 1);
		$this->money->addMoney($player, $jobSalary);
		$msg = $this->translate($player, "messages.work_done", ["salary" => $jobSalary]);
		$player->sendMessage($msg);
	}

	public function onCommand(CommandSender $player, Command $cmd, string $label, array $args) : bool{
		if($cmd->getName() == "job"){
			if($player instanceof Player){
				if($player->hasPermission("advancedjobs.job")){
					if($this->hasJob($player)){
						$this->JobManagerForm($player);
					}else{
						$this->IntroduceForm($player);
						return true;
					}
				}else{
					$player->sendMessage($this->translate($player, "messages.no_permission"));
					return true;
				}
			}else{
				$player->sendMessage($this->translate($player, "messages.command_only_for_players"));
				return true;
			}
		}
		return true;
	}

	public function IntroduceForm(Player $player): SimpleForm{
		$form = new SimpleForm(function (Player $player, $data = null) : void{
			if($data === null) return;
			if($data == 0){
				$this->ChooseJob($player);
			}
			return;
		});
		$form->setTitle($this->translate($player, "menus.intro_title"));
		$form->setContent($this->translate($player, "menus.intro_content"));
		$form->addButton($this->translate($player, "menus.intro_button"));
		$player->sendForm($form);
		return $form;
	}

	public function JobManagerForm(Player $player): SimpleForm{
		$name = strtolower($player->getName());
		$jobID = $this->getJobID($player);
		$jobName = $this->getJobName($jobID, $player);
		$jobInf = $this->getJobInformation($jobID, $player);
		$jobProgress = $this->getProgress($player);
		$jobNextProgress = $this->getNextProgress($player);
		$salary = $this->getSalary($player);
		$form = new SimpleForm(function (Player $player, $data = null) use ($jobID) : void{
			if($data === null) return;
			if($data == 0){
				$this->ConfirmOutJob($player, $jobID);
			}
			return;
		});
		$form->setTitle($this->translate($player, "menus.manager_title"));
		$form->setContent($this->translate($player, "menus.manager_content", ["job" => $jobName, "info" => $jobInf, "progress" => $jobProgress, "next_progress" => $jobNextProgress, "salary" => $salary]));
		$form->addButton($this->translate($player, "menus.manager_button"));
		$player->sendForm($form);
		return $form;
	}

	public function getButtons(?Player $player = null) : array{
		$buttons = [];
		foreach(array_keys($this->jobs->getAll()) as $jobID){
			$buttons[] = $this->getJobName((int) $jobID, $player);
		}
		return $buttons;
	}

	public function ChooseJob(Player $player): CustomForm{
		$form = new CustomForm(function (Player $player, ?array $data = null) : void{
			if($data === null) return;
			$jobID = $data["jobID"] + 1;
			$this->joinJob($player, $jobID);
			$jobName = $this->getJobName($jobID, $player);
			$player->sendMessage($this->translate($player, "messages.joined", ["job" => $jobName]));
		});
		$form->setTitle($this->translate($player, "menus.choose_title"));
		$form->addLabel($this->translate($player, "menus.choose_content"));
		$form->addDropdown($this->translate($player, "menus.choose_dropdown"), $this->getButtons($player), null, "jobID");
		$player->sendForm($form);
		return $form;
	}

	public function ConfirmOutJob(Player $player, int $jobID) : ModalForm{
		$form = new ModalForm(function (Player $player, ?bool $data = null) use ($jobID) : void{
			if($data === null) return;
			if($data == true) {
				$this->outJob($player);
				$player->sendMessage($this->translate($player, "messages.quit"));
				return;
			}
			return;
		});
		$form->setTitle($this->translate($player, "menus.quit_title"));
		$form->setContent($this->translate($player, "menus.quit_content", ["job" => $this->getJobName($jobID, $player)]));
		$form->setButton1($this->translate($player, "menus.yes_button"));
		$form->setButton2($this->translate($player, "menus.no_button"));
		$player->sendForm($form);
		return $form;
	}

	public function onDisable() : void{}
}