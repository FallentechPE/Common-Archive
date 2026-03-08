<?php


namespace Common\entity;


use Common\Main;
use pocketmine\entity\Entity;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

final class EFactory
{

    /** @var array[] */
    const ENTITY_CLASSES = [
        [FireworksRocket::class, ['FireworksRocket']],
    ];

    /** @var Main $plugin */
    private Main $plugin;

    /**
     * EFactory constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    private function init(): void
    {
        foreach (self::ENTITY_CLASSES as $eClass) {
            EntityFactory::getInstance()->register($eClass[0], static function (World $world, CompoundTag $nbt): Entity {
                return new FireworksRocket(EntityDataHelper::parseLocation($nbt, $world));
            }, $eClass[1]);
        }
        $this->plugin->getServer()->getLogger()->info("§f=> §eRegistered §7" . count(self::ENTITY_CLASSES) . " §eEntities! §f<=");
    }

}