<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

class Dispose extends BaseCommand
{

    /**
     * Dispose constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "dispose", "Delete held item", "", ['trash']);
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
        if (!isset($this->pl->disposal[$sender->getName()])) {
            $this->pl->disposal[$sender->getName()] = true;
            $this->sendMessage($sender, "§cSend/Tap again to delete your held item forever, you wont get it back! /disposal");
        } else {
            unset($this->pl->disposal[$sender->getName()]);
            $sender->getInventory()->setItemInHand(VanillaItems::AIR());
            $this->sendMessage($sender, "§eHeld item deleted forever!");
        }
    }

}