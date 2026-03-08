<?php

namespace Common\command;

use Common\Main;
use Common\tasks\BuycraftFix;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;

class VotePoints extends BaseCommand
{

    /** @var int */
    public const RANKUP_COST = 60;

    /**
     * VotePoints constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "vp", "Vote Points", "<help>", ['votepoints']);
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
            case "prizes":
            case "prize":
            case "ru":
            case "rankup":
            case "claim":
                if (!$sender instanceof Player) {
                    $this->sendUsage($sender, $commandLabel);
                    return;
                }
            $api = $this->pl->getServer()->getPluginManager()->getPlugin("PermsX")->getApi();
            if (($rankup = $api->getUserRankUpGroup($sender->getName())) === null) {
                $this->sendMessage($sender, "§eYou have the current highest Rank on the server! No Rank up needed.");
                return;
            }
            if (isset($this->pl->bcUPdate[$sender->getName()])) {
                $this->sendMessage($sender, "§cPlease wait while the webstore details update.");
                return;
            }
            $onSelect = function (array $rows) use ($sender, $api, $rankup, $args): void {
                if (!$sender->isOnline()) return;
                if (empty($rows) or $rows[0]['vp'] < self::RANKUP_COST) {
                    $this->sendMessage($sender, "§4[Error]§c You do not have the required §4" . self::RANKUP_COST . " vp §cneeded to rank up to §b{$rankup->getName()} Rank. §eVote at vote.fallentech.io website to get 1 vp per vote");
                    return;
                }
                if (!isset($this->pl->vpconfirm[$sender->getName()])) {
                    $this->pl->vpconfirm[$sender->getName()] = true;
                    $this->sendMessage($sender, "§eThis command will remove your §6" . self::RANKUP_COST . " vote points §eand give you a rank up to §b{$rankup->getName()} §eRank. To confirm it, do §a/vp ru confirm");
                } else {
                    if (!isset($args[1]) or strtolower($args[1]) !== "confirm") {
                        $this->sendMessage($sender, "§ePlease enter confirm at the end to claim the rankup, §a/vp ru confirm");
                        return;
                    }
                    unset($this->pl->vpconfirm[$sender->getName()]);
                    $onInsert = function (int $insertId, int $affectedRows) use ($sender, $api, $rankup): void {
                        $oldrank = $api->getUserGroup($sender->getName())->getName();
                        if ($oldrank === $rankup->getName()) return;
                        $sender->sendMessage("§cUsed " . self::RANKUP_COST . " vp!");
                        $api->setRank($sender->getName(), $rankup->getName());
                        $this->pl->getServer()->broadcastMessage("§e»>\n" . TextFormat::GOLD . "[FT]»> §b{$sender->getName()} just upgraded to {$rankup->getName()} Rank from /vp ru!" . "\n§e»>");
                        if ($sender->isOnline()) {
                            $this->sendMessage($sender, "§bYour Rank has been updated to §a{$rankup->getName()}");
                            $sender->sendMessage("§7> Updating your buycraft data... Please wait some seconds.");
                        }
                        $this->pl->bcUPdate[$sender->getName()] = true;
                        $this->pl->getLogger()->info("Updating webstore data for §a{$sender->getName()}");
                        $this->pl->getConnector()->executeInsert("vplog.insert", ["name" => $sender->getName(), "oldrank" => $oldrank, "newrank" => $rankup->getName(), "server" => $this->pl->getServerName(), "vpused" => self::RANKUP_COST]);
                        $onComp = function (array $resp) use ($sender): void {
                            unset($this->pl->bcUPdate[$sender->getName()]);
                            if (!isset($resp["resp"])) {
                                $this->pl->getLogger()->error("No 'resp' key found in async task response!");
                                return;
                            }
                            $resp = $resp["resp"];
                            if (!isset($resp["result"])) {
                                $this->pl->getLogger()->error("No 'result' key found from async task curl response!");
                                return;
                            }
                            if ($sender->isOnline()) {
                                $sender->sendMessage("§7> " . $resp["result"]);
                            }
                            $this->pl->getLogger()->info($resp["result"]);
                        };
                        $this->pl->getServer()->getAsyncPool()->submitTask(new BuycraftFix(str_replace(" ", "+", $sender->getName()), $onComp));
                    };
                    self::giveVP($sender, $sender->getName(), -self::RANKUP_COST, $onInsert);
                }
            };
            self::getVP($sender->getName(), $onSelect);
            break;
            case "search":
                if (!$this->pl->isTrusted($sender->getName())) {
                    return;
                }
                if (!isset($args[1]) or isset($args[2])) {
                    $this->sendMessage($sender, "§6Usage: /vp search <player>");
                    return;
                }
                $playerName = $args[1];
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c Invalid player name!");
                    return;
                }
                $onSelect = function (array $rows) use ($sender, $playerName): void {
                    if ($sender instanceof Player && !$sender->isOnline()) return;
                    if (empty($rows)) {
                        $this->sendMessage($sender, "§4[Error]§c No logs found for username `{$playerName}`");
                    } else {
                        $str = "§6VP RU Logs for username §a`{$playerName}`:" . "\n";
                        $i = 0;
                        foreach ($rows as $row) {
                            $str .= "§f" . ++$i . ". §e{$row['oldrank']} §f=> §b{$row['newrank']} §fServer - {$row['server']} §7" . date('m/d/Y', $row['stamp']) . "\n";
                        }
                        $sender->sendMessage($str);
                    }
                };
                $this->pl->getConnector()->executeSelect("vplog.select", ["name" => $playerName], $onSelect);
                break;
            case "points":
            case "point":
                $victim = $sender instanceof Player ? $sender->getName() : null;
                if (isset($args[1])) {
                    $victim = $args[1];
                    if (!Player::isValidUserName($victim)) {
                        $this->sendMessage($sender, "§4[Error]§c Invalid player name!");
                        return;
                    }
                }
                if ($victim === null) {
                    $this->sendMessage($sender, "§6Usage: /vp points <player>");
                    return;
                }
                $onSelect = function (array $rows) use ($sender, $victim): void {
                    if ($sender instanceof Player && !$sender->isOnline()) return;
                    if (empty($rows)) {
                        $vp = 0;
                    } else {
                        $vp = $rows[0]["vp"];
                    }
                    $sender->sendMessage("§6> §a$victim §ehas $vp vp!");
                };
                self::getVP($victim, $onSelect);
                break;
            case "top":
                return;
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
                    $str = "§aTop VotePoints list - §7[§c" . $page . "§7/§c" . $pages . "§7] §a-" . "\n";
                    foreach ($curated as $row) {
                        $str .= "§f" . ++$startnum . ". §b" . $row['name'] . " §f=> §e" . number_format($row['vp']) . "\n";
                    }
                    $sender->sendMessage($str);
                };
                $this->plugin->getConnector()->executeSelect("vp.top", [], $onSelect);
                break;
            case "add":
            case "vote":
            if (!$this->pl->isTrusted($sender->getName())) {
                return;
            }
            if (!isset($args[1]) or isset($args[3])) {
                $this->sendMessage($sender, "§6Usage: /vp vote <player> <points>");
                return;
            }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid user name provided!");
                    return;
                }
                if (!isset($args[2])) $args[2] = 1;
                $vp = $args[2];
                if (!is_int((int) $vp) or $vp < 1) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid vote points specified!");
                    return;
                }
                self::giveVP($sender, $playerName, $vp);
                break;
            case "remove":
            case "rm":
            case "take":
            if (!$this->pl->isTrusted($sender->getName())) {
                return;
            }
            if (!isset($args[1]) or isset($args[3])) {
                $this->sendMessage($sender, "§6Usage: /vp rm <player> <points>");
                return;
            }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid user name provided!");
                    return;
                }
                if (!isset($args[2])) $args[2] = 1;
                $vp = $args[2];
                if (!is_int((int) $vp) or $vp < 1) {
                    $this->sendMessage($sender, "§4[Error] §cInvalid vote points specified!");
                    return;
                }
                self::giveVP($sender, $playerName, -$vp);
                break;
            default:
                $help = "§d============= §l§bVotePoints Help §r§d=============\n";
                $help .= "§a/vp ru - §7Rank up if you have enough points\n";
                $help .= "§a/vp points <player> - §7See anyones Vote Points\n";
                $help .= "§a/vp top - §7Check players with most Voting Points";
                $this->sendMessage($sender, $help);
                break;
        }
    }

    /**
     * @param CommandSender $sender
     * @param string $playerName
     * @param int $vp
     * @param callable|null $onInsert
     */
    private static function giveVP(CommandSender $sender, string $playerName, int $vp, ?callable $onInsert = null): void
    {
        $onSelect = function (array $rows) use ($sender, $playerName, $vp, $onInsert): void {
            if (empty($rows)) {
                $cur = 0;
            } else {
                $cur = $rows[0]["vp"];
            }
            $new = $cur + $vp;
            if ($new < 0) $new = 0;
            $default = function (int $insertId, int $affectedRows) use ($sender, $playerName, $vp, $new): void {
                $sender->sendMessage("§eGave $vp Votepoint(s) to $playerName. Their New balance - $new vp");
                $player = Server::getInstance()->getPlayerExact($playerName);
                if ($player instanceof Player)
                    $player->sendMessage("§eYou received §a$vp §eVotepoint. New balance - §a$new vp");
            };
            Main::getInstance()->getConnector()->executeInsert("vp.insert", ["name" => $playerName, "vp" => $new], $onInsert ?? $default);
        };
        self::getVP($playerName, $onSelect);
    }

    /**
     * @param string $playerName
     * @param callable $onSelect
     */
    private static function getVP(string $playerName, callable $onSelect): void
    {
        Main::getInstance()->getConnector()->executeSelect("vp.select", ["name" => $playerName], $onSelect);
    }

}
