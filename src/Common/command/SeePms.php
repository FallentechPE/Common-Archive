<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class SeePms extends BaseCommand
{

    /**
     * SeePms constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "seepms", "See ping in ms");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->pl->staffapi->isHardStaff($sender->getName())) {
            return;
        }
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /seepms");
            return;
        }
        if (isset($this->pl->seepms[strtolower($sender->getName())])) {
            unset($this->pl->seepms[strtolower($sender->getName())]);
            $this->sendMessage($sender, "§eYou cant see private messages anymore!");
            return;
        }
        $this->pl->seepms[strtolower($sender->getName())] = strtolower($sender->getName());
        $this->sendMessage($sender, "§eYou can now see private messages of players! Dont tell them this or announce, this is only for catching hackers, share screenshots on #staffchat");
    }

}