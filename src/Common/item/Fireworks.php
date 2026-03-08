<?php

declare(strict_types=1);

namespace Common\item;

use Common\entity\FireworksRocket;
use pocketmine\block\Block;
use pocketmine\entity\Location;
use pocketmine\item\Item;
use pocketmine\item\ItemUseResult;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\player\Player;

class Fireworks extends Item {

	public const TYPE_SMALL_SPHERE = 0;
	public const TYPE_HUGE_SPHERE = 1;
	public const TYPE_STAR = 2;
	public const TYPE_CREEPER_HEAD = 3;
	public const TYPE_BURST = 4;

	private array $colors = ["\x00", "\x01", "\x02", "\x03", "\x04", "\x05", "\x06", "\x07", "\x08", "\x09", "\x0a", "\x0b", "\x0c", "\x0d", "\x0e", "\x0f"];

	public function getRandomizedFlightDuration(): int {
		return ($this->getFlightDuration() + 1) * 10 + random_int(0, 5) + random_int(0, 6);
	}

	public function getFlightDuration(): int {
		return $this->getExplosionsTag()->getByte("Flight", 1);
	}

	protected function getExplosionsTag(): CompoundTag {
		$tag = $this->getNamedTag()->getCompoundTag("Fireworks");
		if ($tag === null) {
			$this->getNamedTag()->setTag("Fireworks", $tag = CompoundTag::create());
		}
		return $tag;
	}

	public function setFlightDuration(int $duration): void {
		$this->getExplosionsTag()->setByte("Flight", $duration);
	}

	public function addExplosion(int $type, string $color, string $fade = "", bool $flicker = false, bool $trail = false): void {
		$tag = $this->getExplosionsTag();
		$explosions = $tag->getListTag("Explosions");
		if ($explosions === null) {
			$tag->setTag("Explosions", $explosions = new ListTag());
		}

		$explosions->push(CompoundTag::create()
			->setByte("FireworkType", $type)
			->setByteArray("FireworkColor", $color)
			->setByteArray("FireworkFade", $fade)
			->setByte("FireworkFlicker", $flicker ? 1 : 0)
			->setByte("FireworkTrail", $trail ? 1 : 0)
		);
	}

	public function addRandomExplosion() {
		$this->addExplosion($this->randType(), $this->randColor(), $this->randColor(), $this->randBool(), $this->randBool());
	}

	/**
	 * @return int
	 */
	public function randType(): int {
		return rand(0, 4);
	}

	/**
	 * @return string
	 */
	public function randColor(): string {
		return $this->colors[mt_rand(0, count($this->colors) - 1)];
	}

	/**
	 * @return bool
	 */
	public function randBool(): bool {
		return rand(0, 1) == 1;
	}

	public function onInteractBlock(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, array &$returnedItems): ItemUseResult {
		{
			if ($this->getCustomName() === "§r§a§lFireworks\n§r§fHold to use" && $player->getWorld()->getDisplayName() !== "PvP") {
				$this->addRandomExplosion();

				$entity = new FireworksRocket(Location::fromObject($blockReplace->getPosition()->add(0.5, 0, 0.5), $player->getWorld(), lcg_value() * 360, 90), $this);

				$this->pop();
				$entity->spawnToAll();

				return ItemUseResult::SUCCESS();
			}

			return ItemUseResult::FAIL();
		}
	}
}