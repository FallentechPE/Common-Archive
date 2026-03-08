<?php

declare(strict_types=1);

namespace Common\entity;

use Common\entity\animation\FireworkAnimation;
use Common\item\Fireworks;
use Exception;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\types\CacheableNbt;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;

class FireworksRocket extends Entity
{

    /** @var int */
    public const DATA_FIREWORK_ITEM = 16; //firework item
    /** @var int */
    protected int $lifeTime = 0;
    protected ?Fireworks $fireworks = null;

    protected function getInitialSizeInfo(): EntitySizeInfo
    {
        return new EntitySizeInfo(0.25, 0.25);
    }

    public static function getNetworkTypeId(): string
    {
        return EntityIds::FIREWORKS_ROCKET;
    }

    /**
     * FireworksRocket constructor.
     * @param Location $location
     * @param Fireworks|null $fireworks
     * @param int|null $lifeTime
     */
    public function __construct(Location $location, ?Fireworks $fireworks = null, ?int $lifeTime = null)
    {
        $this->fireworks = $fireworks;
        parent::__construct($location, $fireworks->getNamedTag());
        $this->setMotion(new Vector3(0.001, 0.05, 0.001));

        if ($fireworks->getNamedTag()->getCompoundTag("Fireworks") !== null) {
            try {
                $this->setLifeTime($lifeTime ?? $fireworks->getRandomizedFlightDuration());
            } catch (Exception) {
            }
        }

        $location->getWorld()->broadcastPacketToViewers($location, LevelSoundEventPacket::create(LevelSoundEvent::LAUNCH, $location, -1, ":", false, false));
    }

    /**
     * @param int $life
     */
    public function setLifeTime(int $life): void
    {
        $this->lifeTime = $life;
    }

    /**
     * @param int $tickDiff
     * @return bool
     */
    public function entityBaseTick(int $tickDiff = 1): bool
    {
        if ($this->closed) {
            return false;
        }

        $hasUpdate = parent::entityBaseTick($tickDiff);
        if ($this->doLifeTimeTick()) {
            $hasUpdate = true;
        }

        return $hasUpdate;
    }

    /**
     * @return bool
     */
    protected function doLifeTimeTick(): bool
    {
        if (!$this->isFlaggedForDespawn() and --$this->lifeTime < 0) {
            $this->doExplosionAnimation();
            $this->playSounds();
            $this->flagForDespawn();
            return true;
        }

        return false;
    }

    protected function doExplosionAnimation(): void
    {
        $this->broadcastAnimation(new FireworkAnimation($this), $this->getViewers());
    }

    public function syncNetworkData(EntityMetadataCollection $properties): void
    {
        parent::syncNetworkData($properties);
        $properties->setCompoundTag(self::DATA_FIREWORK_ITEM, new CacheableNbt($this->fireworks->getNamedTag()));
    }

    public function playSounds(): void
    {
        // This late in, there's 0 chance fireworks tag is null
        $fireworksTag = $this->fireworks->getNamedTag()->getCompoundTag("Fireworks");
        if (!isset($fireworksTag)) {
            return;

        }
        $explosionsTag = $fireworksTag->getListTag("Explosions");
        if ($explosionsTag === null) {
            // We don't throw an error here since there are fireworks that can die without noise or particles,
            // which means they are lacking an explosion tag.
            return;
        }

        foreach ($explosionsTag->getValue() as $info) {
            if ($info instanceof CompoundTag) {
                if ($info->getByte("FireworkType", 0) === Fireworks::TYPE_HUGE_SPHERE) {
                    $this->getWorld()->broadcastPacketToViewers($this->location, LevelSoundEventPacket::create(LevelSoundEvent::LARGE_BLAST, $this->location, -1, ":", false, false));
                } else {
                    $this->getWorld()->broadcastPacketToViewers($this->location, LevelSoundEventPacket::create(LevelSoundEvent::BLAST, $this->location, -1, ":", false, false));
                }

                if ($info->getByte("FireworkFlicker", 0) === 1) {
                    $this->getWorld()->broadcastPacketToViewers($this->location, LevelSoundEventPacket::create(LevelSoundEvent::TWINKLE, $this->location, -1, ":", false, false));
                }
            }
        }
    }

    protected function tryChangeMovement(): void
    {
        $this->motion->x *= 1.15;
        $this->motion->y += 0.04;
        $this->motion->z *= 1.15;
    }

	protected function getInitialDragMultiplier(): float {
		return 1;
	}

	protected function getInitialGravity(): float {
		return 1;
	}
}