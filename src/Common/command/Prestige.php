<?php


namespace Common\command;


use Common\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\Server;

class Prestige extends BaseCommand
{

    /**
     * Prestige constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "prestige", "Prestige Help", "<help>", ['pres']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof RconCommandSender) return;
        if ($this->pl->server === "UHC") {
            $this->sendMessage($sender, "§4[Error] §cCommand is disabled here!");
            return;
        }
        if (!isset($args[0])) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        switch (strtolower($args[0])) {
            case "claim":
                if (!$sender instanceof Player) {
                    $this->sendUsage($sender, $commandLabel);
                    return;
                }
                if (isset($this->pl->pgupdate[$sender->getName()])) {
                    $this->sendMessage($sender, "§cPlease wait while the last prestige updates.");
                    return;
                }
                $cost = ["Factions" => 400000000, "Skyblock" => 1500000000];
                foreach ($cost as $c => $money) {
                    if (str_contains($this->pl->config->get("core-name"), $c)) {
                        $main = $this->pl->getMainCore();
                        $user = $main->getUserManager()->getOnlineUser($sender->getName());
                        $formatted = number_format($money);
                        if (!isset($this->pl->pres_claim_confirm[$sender->getName()])) {
                            $this->pl->pres_claim_confirm[$sender->getName()] = true;
                            $this->sendMessage($sender, "§eThis command will cost you §6" . $formatted . "$ §eand for a §cPrestige Token. §eTo confirm it, do §a/pres claim confirm");
                            return;
                        }
                        if (!isset($args[1]) or strtolower($args[1]) !== "confirm") {
                            $this->sendMessage($sender, "§ePlease enter confirm at the end to claim, §a/pres claim confirm");
                            return;
                        }
                        unset($this->pl->pres_claim_confirm[$sender->getName()]);
                        if (!$user->hasMoney($money)) {
                            $this->sendMessage($sender, "§4[Error]§c You dont have enough money to Prestige! Required - §6" . number_format($money) . "$");
                            return;
                        }
                        $this->sendMessage($sender, "§eProcessing...");
                        $user->removeMoney($money);
                        $this->pl->pgupdate[$sender->getName()] = true;
                        $onInsert = function (int $insertId, int $affectedRows) use ($sender, $formatted): void {
                            unset($this->pl->pgupdate[$sender->getName()]);
                            $this->sendMessage($sender, "§ePrestige Successful, used §6" . $formatted . "$");
                            $sender->sendTitle("§e§l+Prestige+");
                        };
                        self::giveTokens($sender, $sender->getName(), 1, $onInsert);
                        break;
                    }
                }
                break;
            case "points":
            case "tokens":
            case "search":
                $victim = $sender instanceof Player ? $sender->getName() : null;
                if (isset($args[1])) {
                    $victim = $args[1];
                    if (!Player::isValidUserName($victim)) {
                        $this->sendMessage($sender, "§4[Error]§c Invalid player name!");
                        return;
                    }
                }
                if ($victim === null) {
                    $this->sendMessage($sender, "§6Usage: /pres tokens <player>");
                    return;
                }
                $onSelect = function (array $rows) use ($sender, $victim): void {
                    if ($sender instanceof Player && !$sender->isOnline()) return;
                    if (empty($rows)) {
                        $cur_pres = 0;
                        $tot_pres = 0;
                    } else {
                        $cur_pres = $rows[0]["current"];
                        $tot_pres = $rows[0]["total"];
                    }
                    $sender->sendMessage("§6> §a$victim §ehas §c$cur_pres Prestige Tokens §ecurrently! Lifetime - §c$tot_pres Tokens");
                };
                self::getPrestige($victim, $onSelect);
                break;
            case "top":
                if (!isset($args[1])) {
                    $args[1] = 1;
                }
                if (!is_int((int) $args[1]) or $args[1] < 1) {
                    $this->sendMessage($sender, "§4[Error]§c Enter a valid page number! Page not found");
                    return;
                }
                $page = (int)$args[1];
                $onSelect = function (array $rows) use ($sender, $page): void {
                    if ($sender instanceof Player && !$sender->isOnline()) return;
                    $total = count($rows);
                    $max = 10;
                    $pages = ceil($total / $max);
                    if ($pages < $page) {
                        $this->sendMessage($sender, "§4[Error]§c That page cannot be found.\nLast page = $pages");
                        return;
                    }
                    $startnum = ($page - 1) * $max;
                    $curated = array_splice($rows, $startnum, $max);
                    $str = "§aTop Prestige Tokens list - §7[§c" . $page . "§7/§c" . $pages . "§7] §a-" . "\n";
                    foreach ($curated as $row) {
                        $str .= "§f" . ++$startnum . ". §b" . $row['name'] . " §f=> §e" . number_format($row['current']) . "\n";
                    }
                    $sender->sendMessage($str);
                };
                $this->plugin->getConnector()->executeSelect("prestige.top", [], $onSelect);
                break;
            case "prize":
            case "prizes":
            case "shop":
            case "buy":
                if (!$sender instanceof Player) {
                    $this->sendUsage($sender, $commandLabel);
                    return;
                }
                $this->sendMessage($sender, "Coming soon!");
                //$this->pl->getMainCore()->sendPrestigeShop($sender);
                break;
            case "add":
                if (!$this->pl->isTrusted($sender->getName())) {
                    return;
                }
                if (!isset($args[1]) or isset($args[3])) {
                    $this->sendMessage($sender, "§6Usage: /pres add <player> <tokens>");
                    return;
                }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid user name provided!");
                    return;
                }
                if (!isset($args[2])) $args[2] = 1;
                $tokens = $args[2];
                if (!is_int((int) $tokens) or $tokens < 1) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid tokens specified!");
                    return;
                }
                self::giveTokens($sender, $playerName, $tokens);
                break;
            case "remove":
            case "rm":
            case "take":
            if (!$this->pl->isTrusted($sender->getName())) {
                return;
            }
            if (!isset($args[1]) or isset($args[3])) {
                $this->sendMessage($sender, "§6Usage: /pres rm <player> <tokens>");
                return;
            }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid user name provided!");
                    return;
                }
                if (!isset($args[2])) $args[2] = 1;
                $tokens = $args[2];
                if (!is_int((int) $tokens) or $tokens < 1) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid tokens specified!");
                    return;
                }
                self::giveTokens($sender, $playerName, -$tokens);
                break;
            default:
                $help = "§d============= §l§cPrestige Help §r§d=============\n";
                $help .= "§a/pres claim - §7Get a Prestige Token for money\n";
                $help .= "§a/pres prizes - §7Buy Prizes from Prestige Shop\n";
                $help .= "§a/pres tokens <player> - §7See anyones Prestige Tokens\n";
                $help .= "§a/pres top - §7Check players with most Prestige Tokens\n";
                $help .= "§f===> Prestige tokens don't reset on Season reset! <===";
                $this->sendMessage($sender, $help);
                break;
        }
    }

    /**
     * @param CommandSender $sender
     * @param string $playerName
     * @param int $tokens
     * @param callable|null $onInsert
     */
    private static function giveTokens(CommandSender $sender, string $playerName, int $tokens, ?callable $onInsert = null): void
    {
        $onSelect = function (array $rows) use ($sender, $playerName, $tokens, $onInsert): void {
            if (empty($rows)) {
                $cur = 0;
                $total = 0;
            } else {
                $cur = $rows[0]["current"];
                $total = $rows[0]["total"];
            }
            $new = $cur + $tokens;
            $tnew = $total + $tokens;
            if ($new < 0) $new = 0;
            if ($tnew < 0) $tnew = 0;
            $default = function (int $insertId, int $affectedRows) use ($sender, $playerName, $tokens, $new, $tnew): void {
                $sender->sendMessage("§eGave $tokens Token(s) to $playerName.");
                $player = Server::getInstance()->getPlayerExact($playerName);
                if ($player instanceof Player)
                    $player->sendMessage("§eYou received §a$tokens §ePrestige Tokens. New balance - §a$new tokens");
            };
            Main::getInstance()->getConnector()->executeInsert("prestige.insert", ["name" => $playerName, "current" => $new, "total" => $tnew], $onInsert ?? $default);
        };
        self::getPrestige($playerName, $onSelect);
    }

    /**
     * @param string $playerName
     * @param callable $onSelect
     */
    private static function getPrestige(string $playerName, callable $onSelect): void
    {
        Main::getInstance()->getConnector()->executeSelect("prestige.select", ["name" => $playerName], $onSelect);
    }

}