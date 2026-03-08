<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Block extends BaseCommand
{

    /**
     * Block constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "block", "Block a players msg");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if (!isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /block <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c That player isnt online!");
            return;
        }
        if ($player->getName() == $sender->getName()) {
            $this->sendMessage($sender, "§4[Error]§c You can't block yourself!");
            return;
        }
        if ($this->pl->staffapi->isSoftStaff($player->getName()) or $player->hasPermission("core.staff")) {
            $this->sendMessage($sender, "§4[Error]§c You cant block staff!");
            return;
        }
        if (isset($this->pl->blocks[strtolower($sender->getName())][strtolower($player->getName())])) {
            $this->sendMessage($sender, "§4[Error]§c You've already blocked that player!");
            return;
        }
        if ($this->pl->server !== "UHC-") {
            if (($main = $this->pl->getMainCore()) !== null) {
                if (isset($main->reply[strtolower($sender->getName())])) unset($main->reply[strtolower($sender->getName())]);
                if (isset($main->reply[strtolower($player->getName())])) unset($main->reply[strtolower($player->getName())]);
            }
        }
        $this->pl->blocks[strtolower($sender->getName())][strtolower($player->getName())] = true;
        $this->sendMessage($sender, "§eYou've blocked §a{$player->getName()}§e! You will not see their messages in main chat or /tell anymore");

    }

}