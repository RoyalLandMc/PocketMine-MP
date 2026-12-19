<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\projectile;

use pocketmine\block\Block;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\math\RayTraceResult;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\world\Position;
use pocketmine\world\WindExplosion;

/**
 * Wind charge thrown by a player: flies straight, deals 1 damage on a direct hit and bursts,
 * knocking back nearby entities without damaging them.
 */
class WindCharge extends Throwable{
	public const BURST_RADIUS = 1.2;
	public const KNOCKBACK_MULTIPLIER = 1.22;
	public const MAX_LIFETIME_TICKS = 200;

	private bool $burst = false;

	public static function getNetworkTypeId() : string{ return EntityIds::WIND_CHARGE_PROJECTILE; }

	protected function getInitialSizeInfo() : EntitySizeInfo{ return new EntitySizeInfo(0.3125, 0.3125); }

	protected function getInitialDragMultiplier() : float{ return 0.0; }

	protected function getInitialGravity() : float{ return 0.0; }

	public function getResultDamage() : int{
		return 1;
	}

	protected function entityBaseTick(int $tickDiff = 1) : bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if(!$this->isFlaggedForDespawn() && $this->ticksLived >= self::MAX_LIFETIME_TICKS){
			$this->flagForDespawn();
		}
		return $hasUpdate;
	}

	protected function onHitEntity(Entity $entityHit, RayTraceResult $hitResult) : void{
		parent::onHitEntity($entityHit, $hitResult);
		$this->burst($this->location->asVector3());
	}

	protected function onHitBlock(Block $blockHit, RayTraceResult $hitResult) : void{
		parent::onHitBlock($blockHit, $hitResult);
		//burst slightly in front of the face that was hit, so the burst is not inside the block
		$normal = Vector3::zero()->getSide($hitResult->getHitFace());
		$this->burst($hitResult->getHitVector()->addVector($normal->multiply(0.25)));
	}

	public function burst(Vector3 $pos) : void{
		if($this->burst){
			return;
		}
		$this->burst = true;
		(new WindExplosion(Position::fromObject($pos, $this->getWorld()), self::BURST_RADIUS, self::KNOCKBACK_MULTIPLIER, $this))->explode();
		$this->flagForDespawn();
	}
}
