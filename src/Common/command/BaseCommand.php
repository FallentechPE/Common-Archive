<?php


namespace Common\command;

use Common\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat;

abstract class BaseCommand extends Command implements PluginOwned
{

    /** @var Main */
    public Main $plugin, $pl;

    /**
     * BaseCommand constructor.
     * @param Main $plugin
     * @param string $name
     * @param string $description
     * @param string $usageMessage
     * @param array $aliases
     */
    public function __construct(Main $plugin, string $name, string $description = "", string $usageMessage = "", array $aliases = [])
    {
        parent::__construct($name, $description, $usageMessage, $aliases);
        $this->pl = $plugin;
        $this->plugin = $plugin;
        $permission = "core.hide";
        if (PermissionManager::getInstance()->getPermission($permission) === null) PermissionManager::getInstance()->addPermission(new Permission($permission));
        $this->setPermission($permission);
    }

    /**
     * @param CommandSender $target
     * @param string|null $permission
     * @return bool
     */
    public function testPermission(CommandSender $target, ?string $permission = null): bool
    {
        return true; // we test them in each command's execute()
    }

    /**
     * @return string
     */
    public function getUsage(): string
    {
        return "/" . parent::getName() . " " . parent::getUsage();
    }

    /**
     * @return Plugin
     */
    public function getPlugin(): Plugin
    {
        return $this->pl;
    }

    /**
     * @param CommandSender $sender
     * @param string $alias
     * @param bool $isConsole
     */
    public function sendUsage(CommandSender $sender, string $alias, bool $isConsole = false): void
    {
        $message = TextFormat::GOLD . "Usage: " . TextFormat::GRAY . "/$alias ";
        if (!$sender instanceof Player) {
            if (!$isConsole) {
                $message = TextFormat::RED . "[Error] Please run this command in-game";
            } else {
                $message .= str_replace("[player]", "<player>", parent::getUsage());
            }
        } else {
            $message .= parent::getUsage();
        }
        $this->sendMessage($sender, $message);
    }

    public function getOwningPlugin(): Plugin
    {
        return $this->plugin;
    }

    /**
     * @param CommandSender $sender
     * @param string $message
     */
    public function sendMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(TextFormat::GREEN . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . TextFormat::GOLD . $message);
    }

}