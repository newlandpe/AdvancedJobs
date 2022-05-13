<?php
namespace LousWiteMC\AdvancedJobs;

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
	public $settings;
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
		$this->saveResource("Language.yml");
		$this->jobs = new Config($this->getDataFolder() . "Jobs.yml", Config::YAML);
		$this->st = new Config($this->getDataFolder() . "Settings.yml", Config::YAML);
		$this->settings = new Config($this->getDataFolder() . "Language.yml");
		$this->money = $this->getServer()->getPluginManager()->getPlugin("EconomyAPI");
		if(is_null($this->money)){
			$this->getServer()->getPluginManager()->disablePlugin($this);
			$this->getServer()->getLogger()->notice("[AdvancedJobs] This plugin required EconomyAPI plugin!\n[AdvancedJobs] You can install it at https://poggit.pmmp.io/p/EconomyAPI/5.7.3-PM4");
		}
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
		$jobName = $this->jobs->get($idJob)["Name"];
		$jobSalary = $this->jobs->get($idJob)["Current-Salary"];
		if($this->getJobType($idJob) == "killer"){
			$this->data->set($name, ["JobID" => "{$idJob}", "JobName" => "{$jobName}", "Progress" => 0, "Default-Next-Progress" => 0, "Salary" => $jobSalary]);
			$this->data->save();
		}else{
			$this->data->set($name, ["JobID" => "{$idJob}", "JobName" => "{$jobName}", "Progress" => 0, "Default-Next-Progress" => 1, "Salary" => $jobSalary]);
			$this->data->save();
		}
	}

	public function getJobName(int $idJob){
		return $this->jobs->get($idJob)["Name"];
	}

	public function getJobID(Player $player){
		$name = strtolower($player->getName());
		if($this->data->exists($name)){
			return strval($this->data->get($name)["JobID"]);
		}else{
			return null;
		}
	}

	public function getJobType(int $jobID){
		return $this->jobs->get($jobID)["Job-Type"];
	}

	public function getJobInformation(int $jobID){
		return $this->jobs->get($jobID)["Information"];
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
		return $this->data->get($name)["Salary"];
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
		$popup = str_replace(["{Progress}", "{NextProgress}"], [$jobProgress, $jobNextProgress], $this->settings->get("Working-Popup"));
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
		$msg = str_replace(["\n", "{Salary}"], ["\n", $jobSalary], $this->settings->get("Done-Progress-Message"));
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
					$player->sendMessage("You do not have permission to run this command.");
					return true;
				}
			}else{
				$player->sendMessage("Please use this in-game");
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
		$form->setTitle($this->settings->get("IntroForm-Title"));
		$form->setContent($this->settings->get("IntroForm-Content"));
		$form->addButton($this->settings->get("IntroForm-ChooseJob-Button"));
		$form->sendToPlayer($player);
		return $form;
	}

	public function JobManagerForm(Player $player): SimpleForm{
		$name = strtolower($player->getName());
		$jobID = $this->getJobID($player);
		$jobName = $this->getJobName($jobID);
		$jobInf = $this->getJobInformation($jobID);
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
		$form->setTitle($this->settings->get("ManagerForm-Title"));
		$form->setContent(str_replace(["{JobName}", "{JobInformation}", "{JobProgress}", "{JobNextProgress}", "\n", "{Salary}"], [$jobName, $jobInf, $jobProgress, $jobNextProgress, "\n", $salary], $this->settings->get("ManagerForm-Content")));
		$form->addButton($this->settings->get("ManagerForm-QuitJob-Button"));
		$form->sendToPlayer($player);
		return $form;
	}

	public function getButtons() : array{
		$buttons = [];
		foreach($this->jobs->getAll() as $all){
			$buttons[] = $all["Name"];
		}
		return $buttons;
	}

	public function ChooseJob(Player $player): CustomForm{
		$form = new CustomForm(function (Player $player, array $data = null) : void{
			if($data === null) return;
			$jobID = $data["jobID"] + 1;
			$this->joinJob($player, $jobID);
			$jobName = $this->getJobName($jobID);
			$player->sendMessage(str_replace("{JobName}", $jobName, $this->settings->get("ChoosedJob-Message")));
		});
		$form->setTitle($this->settings->get("ChooseJobForm-Title"));
		$form->addLabel($this->settings->get("ChooseJobForm-Content"));
		$form->addDropdown($this->settings->get("ChooseJobForm-Dropdown"), $this->getButtons(), null, "jobID");
		$form->sendToPlayer($player);
		return $form;
	}

	public function ConfirmOutJob(Player $player, int $jobID) : ModalForm{
		$form = new ModalForm(function (Player $player, bool $data = null) use ($jobID) : void{
			if($data === null) return;
			if($data == true) {
				$this->outJob($player);
				$player->sendMessage($this->settings->get("Success-OutJob-Message"));
				return;
			}
			return;
		});
		$form->setTitle($this->settings->get("OutJobForm-Title"));
		$form->setContent(str_replace("{JobName}", $this->jobs->get($jobID)["Name"], $this->settings->get("OutJobForm-Content")));
		$form->setButton1($this->settings->get("Yes-Button"));
		$form->setButton2($this->settings->get("No-Button"));
		$form->sendToPlayer($player);
		return $form;
	}

	public function onDisable() : void{}
}