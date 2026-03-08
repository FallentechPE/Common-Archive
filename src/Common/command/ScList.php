<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;

class ScList extends BaseCommand
{

    /**
     * ScList constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "sclist", "Sign commands list", "");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (isset($args[0])) {
            $this->sendMessage($sender, "§c> Usage: /sclist");
            return;
        }
        $list = $this->pl->sclist;
        $liststr = implode(", ", $list);
        $this->sendMessage($sender, '§eSign commands list -');
        $sender->sendMessage($liststr);
        $this->sendMessage($sender, "§6Suggest us to add more frequent commands in our discord server: https://discord.fallentech.io");
    }

}