<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;

class Test extends BaseCommand
{

    /**
     * Test constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "test", "Empty cmd to test something");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->pl->isTrusted($sender->getName())) {
            return;
        }
        // test code
        $sender->sendMessage("test");
    }

}