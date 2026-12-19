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

namespace pocketmine\world;

use pocketmine\entity\Entity;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\particle\WindExplosionParticle;
use pocketmine\world\sound\WindChargeBurstSound;
use function sqrt;

/**
 * Knockback-only burst used by wind charges and the Wind Burst enchantment.
 * Deals no damage and does not touch blocks.
 */
class WindExplosion extends Explosion{

	public function __construct(
		Position $center,
		float $radius,
		private float $knockbackMultiplier,
		private ?Entity $exclude = null,
		private bool $negatesFallDamage = true
	){
		parent::__construct($center, $radius);
	}

	public function explode() : void{
		$center = $this->source;
		$world = $center->getWorld();
		$size = $this->radius * 2;

		$bb = new AxisAlignedBB(
			$center->x - $size - 1, $center->y - $size - 1, $center->z - $size - 1,
			$center->x + $size + 1, $center->y + $size + 1, $center->z + $size + 1
		);
		foreach($world->getNearbyEntities($bb, $this->exclude) as $entity){
			if(!$entity->isAlive() || $entity->isFlaggedForDespawn()){
				continue;
			}
			if($entity instanceof Player && ($entity->isSpectator() || ($entity->isCreative() && $entity->isFlying()))){
				continue;
			}
			$pos = $entity->getPosition();
			$distance = $pos->distance($center) / $size;
			if($distance > 1){
				continue;
			}
			$dx = $pos->x - $center->x;
			$dy = $pos->y + $entity->getEyeHeight() - $center->y;
			$dz = $pos->z - $center->z;
			$length = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
			if($length < 1.0e-7){
				continue;
			}
			$impact = (1 - $distance) * $this->getExposure($center, $entity) * $this->knockbackMultiplier;
			if($impact <= 0){
				continue;
			}
			$scale = $impact / $length;
			$entity->setMotion($entity->getMotion()->add($dx * $scale, $dy * $scale, $dz * $scale));
			if($this->negatesFallDamage && $entity instanceof Player){
				$entity->setFallDamageImpulseY($pos->y);
			}
		}

		$world->addParticle($center, new WindExplosionParticle());
		$world->addSound($center, new WindChargeBurstSound());
	}

	public function getKnockbackMultiplier() : float{
		return $this->knockbackMultiplier;
	}
}
