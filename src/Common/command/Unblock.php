<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Unblock extends BaseCommand
{

    /**
     * Unblock constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "unblock", "Unblock a blocked person");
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
            $this->sendMessage($sender, "§cUsage: /unblock <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (!isset($this->pl->blocks[strtolower($sender->getName())][$playerName])) {
            $this->sendMessage($sender, "§4[Error]§c You've not blocked that player!");
            return;
        }
        unset($this->pl->blocks[strtolower($sender->getName())][$playerName]);
        $this->sendMessage($sender, "§eYou've unblocked §a{$playerName}§e! You can see their messages in main chat and /tell now!");

    }

}