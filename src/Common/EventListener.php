<?php

namespace Common;

use alvin0319\CustomItemLoader\CustomItems;
use JsonException;
use pocketmine\block\Air;
use pocketmine\block\BaseSign;
use pocketmine\block\utils\SignText;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Skin;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\block\LeavesDecayEvent;
use pocketmine\event\block\SignChangeEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\inventory\CraftItemEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerBlockPickEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemConsumeEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerToggleSwimEvent;
use pocketmine\event\server\CommandEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\DisconnectPacket;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use pocketmine\utils\TextFormat as TF;

class EventListener implements Listener
{

    /** @var Main */
    private Main $plugin, $pl;

    /**
     * EventListener constructor.
     *
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->pl = $plugin;
        $plugin->getServer()->getPluginManager()->registerEvents($this, $plugin);
    }

    /**
     * @param PlayerQuitEvent $event
     */
    public function onQuit(PlayerQuitEvent $event): void
    {
        $player = $event->getPlayer();
        unset($this->plugin->peace[$player->getName()]);
    }

    /**
     * @param EntityDeathEvent $event
     *
     * @priority MONITOR
     */
    public function onEntityDeath(EntityDeathEvent $event): void
    {
        $entity = $event->getEntity();
        $cause = $entity->getLastDamageCause();
        if ($cause instanceof EntityDamageByEntityEvent) {
            $damager = $cause->getDamager();
            if ($damager instanceof Player && $entity instanceof Player) {
                $exp = min(91, $entity->getXpManager()->getCurrentTotalXp());
                if ($exp > 0) { //xp added in core
                    $entity->getXpManager()->setCurrentTotalXp(0);
                }
            }
        }
    }

    /**
     * @param BlockBreakEvent $event
     *
     * @priority MONITOR
     */
    public function onBreak(BlockBreakEvent $event): void
    {
        if ($event->isCancelled()) return;
        if ($event->getXpDropAmount() > 0 && $event->getBlock() !== VanillaBlocks::MONSTER_SPAWNER()) {
            Main::safeXPAdd($event->getPlayer(), $event->getXpDropAmount());
            $event->getPlayer()->sendPopup("§e§l>> §aAuto XP - §6Added §d{$event->getXpDropAmount()} §6XP §e<<§r");
            $event->setXpDropAmount(0);
        }
    }

    /**
     * @param SignChangeEvent $event
     */
    public function onSignChange(SignChangeEvent $event): void
    {
        $newText = $event->getNewText();
        $line0 = strtolower(preg_replace('/[^a-zA-Z0-9\[\]]+/', '', self::cleanAll($newText->getLine(0))));
        if ($line0 === "[elevator]") {
            if (strtolower($newText->getLine(1)) == "up" || strtolower($newText->getLine(1)) == "down") {
                $newLines = [];
                $newLines[] = "§7[§aElevator§7]§r";
                $newLines[] = ucfirst(strtolower($newText->getLine(1)));
                $newLines[] = "";
                $newLines[] = "";
                $event->setNewText(new SignText($newLines));
            }
        } elseif ($line0 === "[sign]") {
            $newLines = [];
            $newLines[] = "[Sign]";
            $newLines[] = "§a{$event->getPlayer()->getName()}";
            $newLines[] = "§ewas here!";
            $newLines[] = "";
            $event->setNewText(new SignText($newLines));
        }
    }

    public static function cleanAll(string $string): string
    {
        return str_replace(TextFormat::ESCAPE, "", preg_replace("/" . TextFormat::ESCAPE . "[0-9a-zA-Z]/u", "", $string));
    }

    /**
     * @param PlayerInteractEvent $event
     *
     * @ignoreCancelled false
     */
    public function onInteract(PlayerInteractEvent $event): void
    {
        if (in_array($event->getPlayer()->getWorld()->getDisplayName(), ['PvP', 'nether'], true)) return;
        if ($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK) return;
        $player = $event->getPlayer();
        $block = $event->getBlock();
        $vec = $block->getPosition()->asVector3();
        if ($block instanceof BaseSign) {
            $lines = $block->getText();
            if ($lines->getLine(0) == "§7[§aElevator§7]§r") {
                if (isset($this->pl->eletimer[$player->getName()])) {
                    $time = 3;
                    if (($left = time() - $this->pl->eletimer[$player->getName()]) < $time) {
                        if (!isset($this->pl->using[$player->getName()]) || $this->pl->using[$player->getName()] <= time()) {
                            $this->pl->using[$player->getName()] = time() + 1;
                            $this->sendMessage($player, "You need to wait §a" . ($time - $left) . " §cseconds to use elevator again!");
                        }
                        return;
                    } else unset($this->pl->eletimer[$player->getName()]);
                }
                $this->sendTo($player, $vec, strtolower($lines->getLine(1)));
            }
            if ($event->isCancelled()) return;

            $linestr = $lines->getLine(0) . $lines->getLine(1) . $lines->getLine(2) . $lines->getLine(3);
            if (str_contains($linestr, "§k")) {
                $event->cancel();
                return;
            }

            $lineclr = strtolower(TF::clean($linestr));
            $lineclr = preg_replace('/\s+/', ' ', $lineclr);

            if (str_starts_with($lineclr, './')) $lineclr = substr($lineclr, 1);
            if (str_starts_with($lineclr, "/")) {
                $command = substr($lineclr, 1);
                $maincmd = explode(" ", $command);
                if (in_array($maincmd[0], $this->pl->sclist)) {
                    $event->cancel();
                    if (isset($this->pl->signtimer[$player->getName()])) {
                        $time = 2;
                        if (($left = time() - $this->pl->signtimer[$player->getName()]) < $time) {
                            if (!isset($this->pl->using[$player->getName()]) || $this->pl->using[$player->getName()] <= time()) {
                                $this->pl->using[$player->getName()] = time() + 1;
                                $this->sendMessage($player, "You need to wait §a" . ($time - $left) . " §cseconds to use the sign again!");
                            }
                            return;
                        } else unset($this->pl->signtimer[$player->getName()]);
                    }
                    $this->pl->signtimer[$player->getName()] = time();

                    $disabledis = ["takeover", "wartp", "war", "request", "job", "req", "fire", "fireall", "makeleader", "makeowner", "invite", "ask", "addhelper", "inv", "remove", "removehelper", "rmhelper", "newleader", "newowner", "reset", "clear", "delete", "disband", "rename", "promote", "addadmin", "makeadmin", "addcoowner", "makecoowner", "promo"];

                    if ($maincmd[0] === "is") {
                        if (isset($maincmd[1]) && in_array($maincmd[1], $disabledis, true)) {
                            $this->sendMessage($player, "That island subcommand is not available for signs!");
                            return;
                        }
                    }
                    $player->chat("/" . $command);
                }
            }
        }
    }

    /**
     * @param EntityDamageEvent $event
     * @priority LOWEST
     */
    public function onDamage(EntityDamageEvent $event): void
    {
        $entity = $event->getEntity();
        if ($entity instanceof Player) {
            if ($event->getCause() === EntityDamageEvent::CAUSE_FALL && $entity->getArmorInventory()->getChestplate()->getVanillaName() === VanillaItems::ELYTRA()->getVanillaName()) {
                $event->cancel();
            }
        }
		if ($event instanceof EntityDamageByEntityEvent && $entity instanceof Player) {
			if ($event->getDamager() instanceof Player) {
				if (isset($this->pl->peace[$entity->getName()])) {
					foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
						$entity->showPlayer($players);
					}
					unset($this->pl->peace[$entity->getName()]);
				}
			}
		}
    }

    /**
     * @param Player $sender
     * @param string $message
     */
    public function sendMessage(Player $sender, string $message): void
    {
        $sender->sendMessage(TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . TextFormat::RED . $message);
    }

    /**
     * @param Player $player
     * @param Vector3 $vec
     * @param String $dir
     */
    public function sendTo(Player $player, Vector3 $vec, string $dir): void
    {
        $closest = 0;
        $level = $player->getWorld();
        $str = '';
        if ($dir == 'up') {
            $newY = $vec->getY() + 11;
            if ($newY > 255) $limit = 255;
            else    $limit = $newY;
            $str = 'above';
            for ($i = $vec->getY() + 1; $i <= $limit; $i++) {
                $vector = new Vector3($vec->getX(), $i, $vec->getZ());
                $block = $level->getBlock($vector);
                if ($block instanceof BaseSign) {
                    $line = $block->getText();
                    if ($line->getLine(0) == "§7[§aElevator§7]§r") {
                        $closest = 1;
                        if (!$level->getBlock(new Vector3($vec->getX(), $i + 1, $vec->getZ())) instanceof Air) continue;
                        $closest = $vector;
                        break;
                    }
                }
            }
        } elseif ($dir == 'down') {
            $newY = $vec->getY() - 11;
            if ($newY < 0) $limit = 0;
            else    $limit = $newY;
            $str = 'below';
            for ($i = $vec->getY() - 1; $i >= $limit; $i--) {
                $vector = new Vector3($vec->getX(), $i, $vec->getZ());
                $block = $level->getBlock($vector);
                if ($block instanceof BaseSign) {
                    $line = $block->getText();
                    if ($line->getLine(0) == "§7[§aElevator§7]§r") {
                        $closest = 1;
                        if (!$level->getBlock(new Vector3($vec->getX(), $i + 1, $vec->getZ())) instanceof Air) continue;
                        $closest = $vector;
                        break;
                    }
                }
            }
        }
        if ($closest instanceof Vector3) {
            $player->teleport($closest);
            $this->sendMessage($player, "§aTeleported to the Elevator §b$str!");
            $this->pl->eletimer[$player->getName()] = time();
        } elseif ($closest == 1) $this->sendMessage($player, "Destroy the block above the elevator sign §a$str! §cOr else the player will suffocate");
        else $this->sendMessage($player, "No other Elevator sign found to travel §a$str! §cElevator limit -> 10 blocks");
    }

    public function onSwim(PlayerToggleSwimEvent $event)
    {
        $event->cancel();
    }

    /**
     * @param DataPacketSendEvent $event
     */
    public function onDataPacketSend(DataPacketSendEvent $event): void
    {
        $pks = $event->getPackets();
        foreach ($pks as $pk) {
            if ($pk instanceof DisconnectPacket) {
                $msg = strtolower($pk->message);
                if ($msg === 'internet server error') {
                    $pk->message = TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . "§cYou've caught a bug!\n§ePlease contact staff on §ahttps://discord.gg/fallentech §efor fixing!";
                } elseif ($msg === 'server is whitelisted') {
                    $pk->message = TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . "§bServer is currently in maintenance!\n§eDiscord - §ahttps://discord.gg/fallentech\n§eTwitter - §f@§dRealFallenTech!";
                } elseif ($msg === 'xuid does not match (possible impersonation attempt)') {
                    $pk->message = TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . "§bPossible impersonation attack!\n§eDiscord - §ahttps://discord.gg/fallentech\n§eTwitter - §f@§dRealFallenTech!";
                } elseif ($msg === 'player destroyed') {
                    $pk->message = TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . "§bServer restarted, possible error!";
                }
            }
        }
    }

    /**
     * @param LeavesDecayEvent $ev
     */
    public function onDecay(LeavesDecayEvent $ev): void
    {
        if ($ev->getBlock()->getPosition()->getWorld()->getDisplayName() === "PvP") {
            $ev->cancel();
        }
    }

    /**
     * @param CommandEvent $event
     */
    public function onDM(CommandEvent $event): void
    {
        $player = $event->getSender();
		if (!$player instanceof Player) {
			return;
		}
        $cmdline = trim($event->getCommand());
        if ($cmdline === "") return;
        if (!isset($cmdline[0]) or $cmdline[0] !== "/") return;
        $cmd = explode(' ', $event->getCommand());
        $commands = ["tell", "m", "msg", "whisper", "dm", "pm", "reply", "r", "w", "brag", "showcase", "tpa", "tpahere"];
        if (in_array(substr($cmd[0], 1), $commands)) {
            if (isset($this->pl->peace[$player->getName()])) {
                $this->sendMessage($player, "§cYou are in §epeace §cmode, do /peace again to get out!");
                $event->cancel();
                return;
            }
            if (isset($cmd[1])) {
                $players = $this->pl->getServer()->getPlayerByPrefix(strtolower($cmd[1]));
                if ($players instanceof Player) {
                    if (isset($this->pl->peace[$players->getName()])) {
                        $this->sendMessage($player, "§a{$players->getName()} §cis in §epeace §cmode, /peace!");
                        $event->cancel();
                        return;
                    }
                    if (isset($this->pl->blocks[strtolower($players->getName())][strtolower($player->getName())])) {
                        $this->sendMessage($player, "§a{$players->getName()} §chas blocked you!");
                        $event->cancel();
                        return;
                    }
                    if (isset($this->pl->blocks[strtolower($player->getName())][strtolower($players->getName())])) {
                        $this->sendMessage($player, "§cYou have blocked §a{$players->getName()}");
                        $event->cancel();
                    }
                }
            }
        }
    }

    /**
     * @param CraftItemEvent $event
     */
    public function onCraft(CraftItemEvent $event): void
    {
        $player = $event->getPlayer();
        if ($player->isSneaking()) {
            $this->sendMessage($player, "§cDont crouch while crafting.");
            $event->cancel();
        }
    }

    /**
     * @param PlayerBlockPickEvent $ev
     */
    public function onBlockPick(PlayerBlockPickEvent $ev): void
    {
        $block = $ev->getBlock(); //creative middle clicking dupe fix
        if ($block === VanillaBlocks::CHEST() || $block === VanillaBlocks::ENDER_CHEST() || $block === VanillaBlocks::TRAPPED_CHEST() || $block === VanillaBlocks::FURNACE()) $ev->cancel();
    }

    /**
     * @param PlayerInteractEvent $ev
     *
     * @priority HIGHEST
     */
    public function wpInteract(PlayerInteractEvent $ev): void
    {
        if ($ev->isCancelled()) return;
        $pl = $ev->getPlayer();
        $world = $pl->getWorld()->getDisplayName();
        if (!isset($this->pl->wcfg[$world]["banitem"])) return;
        $item = $ev->getItem();
        if (!isset($this->pl->wcfg[$world]["banitem"][$item->getVanillaName()])) return;
        if (isset($this->pl->gandalf->edit[$pl->getName()])) return;
        $ev->cancel();
    }

    /**
     * @param PlayerItemConsumeEvent $ev
     *
     * @priority LOWEST
     */
    public function onConsume(PlayerItemConsumeEvent $ev): void
    {
        if ($ev->isCancelled()) return;
        $pl = $ev->getPlayer();
        if ($pl->hasPermission("wp.banitem.exempt")) return;
        $world = $pl->getWorld()->getDisplayName();
        if (!isset($this->pl->wcfg[$world]["banitem"])) return;
        $item = $ev->getItem();
        if (!isset($this->pl->wcfg[$world]["banitem"][$item->getVanillaName()])) return;
        $ev->cancel();
    }

    /**
     * @param BlockBreakEvent $ev
     *
     * @priority LOWEST
     */
    public function onBlockBreak(BlockBreakEvent $ev): void
    {
        if ($ev->isCancelled()) return;
        $pl = $ev->getPlayer();
        $world = $pl->getWorld()->getDisplayName();
        if (isset($this->pl->wcfg[$world]["protect"])) {
            if ($this->pl->wcfg[$world]["protect"] == "protect") {
                if (!isset($this->pl->gandalf->edit[$pl->getName()])) {
                    $ev->cancel();
                    return;
                }
            }
        }
        if (!isset($this->pl->wcfg[$world]["banitem"])) return;
        $item = $ev->getItem();
        if (!isset($this->pl->wcfg[$world]["banitem"][$item->getVanillaName()])) return;
        $ev->cancel();
    }

    /**
     * @param PlayerInteractEvent $ev
     *
     * @priority LOW
     */
    public function onCreativeInteract(PlayerInteractEvent $ev): void
    {
        $player = $ev->getPlayer();
        $item = $ev->getItem();
        if ($player->isCreative() && $item->hasCustomName() && $item->getVanillaName() !== VanillaItems::WOODEN_AXE()->getVanillaName()) {
            $player->sendTip("§cYou're in creative mode");
            $ev->cancel();
        }
    }

    /**
     * @param BlockPlaceEvent $ev
     *
     * @priority LOWEST
     */
    public function onCreativePlace(BlockPlaceEvent $ev): void
    {
        $player = $ev->getPlayer();
        $item = $ev->getItem();
        if ($player->isCreative() && $item->hasCustomName()) {
            $player->sendTip("§cYou're in creative mode");
            $ev->cancel();
        }
    }

    /**
     * @param BlockPlaceEvent $ev
     *
     * @priority LOWEST
     */
    public function onBlockPlace(BlockPlaceEvent $ev): void
    {
        if ($ev->isCancelled()) return;
        $pl = $ev->getPlayer();
        $world = $pl->getWorld()->getDisplayName();
        if (isset($this->pl->wcfg[$world]["protect"])) {
            if ($this->pl->wcfg[$world]["protect"] === "protect") {
                if (!isset($this->pl->gandalf->edit[$pl->getName()])) {
                    $ev->cancel();
                    return;
                }
            }
        }
        if (!isset($this->pl->wcfg[$world]["banitem"])) return;
        $item = $ev->getItem();
        if (!isset($this->pl->wcfg[$world]["banitem"][$item->getVanillaName()])) return;
        $ev->cancel();
    }

    /**
     * @param CommandEvent $ev
     *
     * @priority LOWEST
     */
    public function onCmd(CommandEvent $ev): void
    {
        if ($ev->isCancelled()) return;
        $pl = $ev->getSender();
		if (!$pl instanceof Player) {
			return;
		}
        $world = $pl->getWorld()->getDisplayName();
        if (!isset($this->pl->wcfg[$world]["bancmds"])) return;
        $cmdline = trim($ev->getCommand());
        if ($cmdline == "") return;
        $cmdline = preg_split('/\s+/', $cmdline);
        $cmd = strtolower($cmdline[0]);
        if (!isset($this->pl->wcfg[$world]["bancmds"][$cmd])) return;
        $pl->sendMessage("§cThat command is banned here! Try it somewhere else!");
        $ev->cancel();
    }

    /**
     * @param PlayerExhaustEvent $event
     */
    public function onExhaust(PlayerExhaustEvent $event): void
    {
        $player = $event->getPlayer();
        $cause = $event->getCause();
        if ($player->getWorld()->getDisplayName() === $this->pl->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName()) $event->cancel();
        if ($cause === PlayerExhaustEvent::CAUSE_JUMPING || $cause === PlayerExhaustEvent::CAUSE_SPRINT_JUMPING || $cause === PlayerExhaustEvent::CAUSE_SPRINTING || $cause === PlayerExhaustEvent::CAUSE_WALKING) $event->cancel();
    }

    /**
     * @param PlayerJoinEvent $event
     *
     * @priority MONITOR
     */
    public function onJoin(PlayerJoinEvent $event): void
    {
        $player = $event->getPlayer();
        foreach ($this->plugin->peace as $players) {
            if (($peaceplayer = $this->pl->getServer()->getPlayerExact($players)) instanceof Player) {
                $peaceplayer->hidePlayer($player);
            }
        }
        //$this->setTemplate($player);
    }

    private function setTemplate(Player $player): void
    {
        $img = imagecreatetruecolor(64, 64);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);
        // Allocate colors...
        $colors = [];
        $bytes = $player->getSkin()->getSkinData();
        //echo "BYTES=".strlen($bytes)."\n";//##DEBUG
        $x = $y = $c = 0;
        while ($y < 64) {
            $cid = substr($bytes, $c, 3);
            if (!isset($colors[$cid])) {
                $r = isset($cid[0]) ? ord($cid[0]) : 0;
                $g = isset($cid[1]) ? ord($cid[1]) : 0;
                $b = isset($cid[2]) ? ord($cid[2]) : 0;
                $colors[$cid] = imagecolorallocatealpha($img, $r, $g, $b, 0);
            }
            imagesetpixel($img, $x, $y, $colors[$cid]);
            $x++;
            $c += 4;
            if ($x === 64) {
                $x = 0;
                $y++;
            }
        }
        $img = imagescale($img, 128, 128);
        //echo  "COLORS=".count($colors)."\n";//##DEBUG
        $fn = $this->pl->getDataFolder() . "skin.png";
        if (!imagepng($img, $fn)) {
            imagedestroy($img);
            return;
        }
        imagedestroy($img);
        $b = $this->pl->getDataFolder() . "template.png";
        $dest = imagecreatefrompng($fn);
        $src = imagecreatefrompng($b);
        list($width, $height) = getimagesize($b);
        imagecopy($dest, $src, 0, 0, 0, 0, $width, $height);
        imageAlphaBlending($dest, false);
        imageSaveAlpha($dest, true);
        $merged = $this->pl->getDataFolder() . "merged.png";
        imagepng($dest, $merged);
        imagedestroy($dest);
        imagedestroy($src);
        $img = @imagecreatefrompng($fn);
        $skinbytes = '';
        $l = (int)@getimagesize($fn)[1];
        for ($y = 0; $y < $l; $y++) {
            for ($x = 0; $x < 128; $x++) {
                $argb = @imagecolorat($img, $x, $y);
                $a = ((~(($argb >> 24))) << 1) & 0xff;
                $r = ($argb >> 16) & 0xff;
                $g = ($argb >> 8) & 0xff;
                $b = $argb & 0xff;
                $skinbytes .= chr($r) . chr($g) . chr($b) . chr($a);
            }
        }
        @imagedestroy($img);
        $skin = $player->getSkin();
        try {
            $player->setSkin(new Skin("Standard_Custom", $bytes, $skin->getCapeData(), "geometry.Wings2", file_get_contents($this->pl->getDataFolder() . "test_geometry.json")));
        } catch (JsonException) {
        }
        $player->sendSkin();
    }

    /**
     * @param PlayerChatEvent $event
     */
    public function onChat(PlayerChatEvent $event): void
    {
        if ($event->isCancelled()) return;
        $player = $event->getPlayer();
        if (isset($this->pl->peace[$player->getName()])) {
            $event->setRecipients([$player]);
            return;
        }
        $recipients = $event->getRecipients();
        foreach ($recipients as $key => $players) {
            if ($players instanceof Player) {
                if (isset($this->pl->peace[$players->getName()])) {
                    unset($recipients[$key]);
                    continue;
                }
                if (isset($this->pl->blocks[strtolower($players->getName())][strtolower($player->getName())])) {
                    unset($recipients[$key]);
                }
            }
        }
        $event->setRecipients($recipients);
    }

}
