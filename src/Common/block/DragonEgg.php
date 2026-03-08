<?php


namespace Common\block;

use pocketmine\block\Opaque;

class DragonEgg extends Opaque
{

//    public function __construct()
//    {
//        parent::__construct(new BlockIdentifier(BlockTypeIds::DRAGON_EGG, 0), "Dragon Egg", new BlockTypeInfo(new BlockBreakInfo(3.0, BlockToolType::NONE, 0, 45.0)));
//    }

    /**
     * @return int
     */
    public function getLightLevel(): int
    {
        return 1;
    }

}