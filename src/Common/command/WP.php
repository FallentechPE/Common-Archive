<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\item\LegacyStringToItemParser;
use pocketmine\item\LegacyStringToItemParserException;
use pocketmine\item\StringToItemParser;
use pocketmine\player\Player;

class WP extends BaseCommand
{

    /**
     * WP constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "wp", "World Protect");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in-game");
            return;
        }
        if (!$this->plugin->isTrusted($sender->getName())) {
            $this->sendMessage($sender, "§4[Error]§c No Permission!");
            return;
        }
        if (!isset($args[0])) {
            $this->sendMessage($sender, "§6Usage: /wp <banitem | bancmd | unbanitem | unbancmd | protect | bancmdlist | banitemlist>");
            return;
        }
        if (!isset($this->pl->wcfg[$sender->getWorld()->getDisplayName()])) {
            $this->sendMessage($sender, "§4[Error]§c World protect config not found for this world!");
            return;
        }
        switch (strtolower($args[0])) {
            case "banitemlist":
                if (isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <banitemlist>");
                    break;
                }
                $lvl = $sender->getWorld()->getDisplayName();
                $this->sendMessage($sender, "Banned items for world §6`{$lvl}` §f:");
                $str = "";
                foreach ($this->pl->wcfg[$lvl]["banitem"] as $id => $name) {
                    $str .= $id . ":§a" . $name . "§f, ";
                }
                $sender->sendMessage("§f- " . substr($str, 0, -2));
                break;
            case "bancmdlist":
                if (isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <bancmdlist>");
                    break;
                }
                $lvl = $sender->getWorld()->getDisplayName();
                $this->sendMessage($sender, "Banned commands for world §6`{$lvl}` §f:");
                $sender->sendMessage("§f- " . implode(", ", $this->pl->wcfg[$lvl]["bancmds"]));
                break;
            case "banitem":
                if (!isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <banitem> <item id>");
                    break;
                }
                $name = $args[1];
				$item = StringToItemParser::getInstance()->parse($name);
				if ($item === null) {
					try {
						$item = LegacyStringToItemParser::getInstance()->parse($name);
					} catch (LegacyStringToItemParserException) {
						$this->sendMessage($sender, "§4[Error]§c Invalid item specified");
						break;
					}
				}
                $lvl = $sender->getWorld()->getDisplayName();
                if (isset($this->pl->wcfg[$lvl]["banitem"][$item->getVanillaName()])) {
                    $this->sendMessage($sender, "§4[Error]§c Item already banned in this world!");
                } else {
                    $this->pl->wcfg[$lvl]["banitem"][$item->getVanillaName()] = $item->getName();
                    $this->sendMessage($sender, "§6{$item->getName()} §fItem successfully banned in §6{$lvl} §fworld!");
                }
                break;
            case "unbanitem":
                if (!isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <unbanitem> <item id>");
                    break;
                }
				$name = $args[1];
				$item = StringToItemParser::getInstance()->parse($name);
				if ($item === null) {
					try {
						$item = LegacyStringToItemParser::getInstance()->parse($name);
					} catch (LegacyStringToItemParserException) {
						$this->sendMessage($sender, "§4[Error]§c Invalid item specified");
						break;
					}
				}
                $lvl = $sender->getWorld()->getDisplayName();
                if (!isset($this->pl->wcfg[$lvl]["banitem"][$item->getVanillaName()])) {
                    $this->sendMessage($sender, "§4[Error]§c Item not banned in this world!");
                } else {
                    unset($this->pl->wcfg[$lvl]["banitem"][$item->getVanillaName()]);
                    $this->sendMessage($sender, "§6{$item->getName()} §fItem successfully unbanned in §6{$lvl} §fworld!");
                }
                break;
            case "bancmd":
                if (!isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <bancmd> <cmd>");
                    break;
                }
                $command = strtolower($args[1]);
                if (!str_contains($command, "/") or str_contains($command, "./") or strpos($command, "/") != 0) {
                    $this->sendMessage($sender, "§4[Error]§c Invalid command specified! §6Usage: /wp bancmd /command");
                    break;
                }
                $lvl = $sender->getWorld()->getDisplayName();
                if (isset($this->pl->wcfg[$lvl]["bancmds"][$command])) {
                    $this->sendMessage($sender, "§4[Error]§c Command already banned in this world!");
                } else {
                    $this->pl->wcfg[$lvl]["bancmds"][$command] = $command;
                    $this->sendMessage($sender, "§6{$command} §fcommand successfully banned in §6{$lvl} §fworld!");
                }
                break;
            case "unbancmd":
                if (!isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <unbancmd> <cmd>");
                    break;
                }
                $command = strtolower($args[1]);
                if (!str_contains($command, "/") or str_contains($command, "./") or strpos($command, "/") != 0) {
                    $this->sendMessage($sender, "§4[Error]§c Invalid command specified! §6Usage: /wp bancmd /command");
                    break;
                }
                $lvl = $sender->getWorld()->getDisplayName();
                if (!isset($this->pl->wcfg[$lvl]["bancmds"][$command])) {
                    $this->sendMessage($sender, "§4[Error]§c Command not banned in this world! Use /wp bancmdlist");
                } else {
                    unset($this->pl->wcfg[$lvl]["bancmds"][$command]);
                    $this->sendMessage($sender, "§6{$command} §fcommand successfully unbanned in §6{$lvl} §fworld!");
                }
                break;
            case "protect":
                if (!isset($args[1])) {
                    $this->sendMessage($sender, "§6Usage: /wp <protect> <yes | no>");
                    break;
                }
                $flag = strtolower($args[1]);
                if ($flag != "yes" && $flag != "no") {
                    $this->sendMessage($sender, "§6Usage: /wp <protect> <yes | no>");
                    break;
                }
                $lvl = $sender->getWorld()->getDisplayName();
                if ($this->pl->wcfg[$lvl]["protect"] == "protect" && $flag == "yes") {
                    $this->sendMessage($sender, "§4[Error]§c World already protected!");
                } else {
                    if ($flag == "yes") {
                        $this->pl->wcfg[$lvl]["protect"] = "protect";
                        $msg = "§6$lvl §fworld is now protected";
                    } else {
                        $this->pl->wcfg[$lvl]["protect"] = "no";
                        $msg = "§6$lvl §fworld is now not protected";
                    }
                    $this->sendMessage($sender, $msg);
                }
                break;
            default:
                $this->sendMessage($sender, "§6Usage: /wp <banitem | bancmd | unbanitem | unbancmd | protect | bancmdlist | banitemlist>");
                break;
        }
    }

}