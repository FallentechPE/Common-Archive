<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Extinguish extends BaseCommand
{

    /**
     * Extinguish constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "ext", "Extinguish fire on you", "", ['extinguish']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§cRun command in game.");
            return;
        }
        if ($sender->getWorld()->getDisplayName() === 'PvP') {
            $this->sendMessage($sender, "§4[Error]§c Cant use that command here");
            return;
        }
        $sender->extinguish();
        $this->sendMessage($sender, "§eYou were extinguished!");
    }

}