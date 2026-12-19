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

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\player\Player;
use pocketmine\world\sound\MaceSmashSound;
use pocketmine\world\WindExplosion;
use function max;
use function min;

class Mace extends Tool{
	/** Minimum fall distance (blocks) for a smash attack. */
	public const SMASH_MIN_FALL_DISTANCE = 1.5;
	/** Fall distance above which the heavy ground sound and doubled area knockback are used. */
	public const SMASH_HEAVY_FALL_DISTANCE = 5.0;

	public const AREA_KNOCKBACK_RADIUS = 3.5;
	public const AREA_KNOCKBACK_POWER = 0.7;
	public const AREA_KNOCKBACK_VERTICAL = 0.7;

	public const WIND_BURST_RADIUS = 3.5;

	public function getMaxDurability() : int{
		return 501;
	}

	public function getAttackPoints() : int{
		return 6;
	}

	public function getEnchantability() : int{
		return 15;
	}

	public function onAttackEntity(Entity $victim, array &$returnedItems) : bool{
		return $this->applyDamage(1);
	}

	public function onDestroyBlock(Block $block, array &$returnedItems) : bool{
		if(!$block->getBreakInfo()->breaksInstantly()){
			return $this->applyDamage(2);
		}
		return false;
	}

	public static function canSmashAttack(Player $attacker) : bool{
		return
			$attacker->getFallDistance() >= self::SMASH_MIN_FALL_DISTANCE &&
			!$attacker->isOnGround() &&
			!$attacker->isFlying();
	}

	/**
	 * Extra damage for a smash attack after falling the given distance:
	 * +4 per block for the first 3 blocks, +2 per block for the next 5, +1 per block after that.
	 * Density adds 0.5 per block per level.
	 */
	public function getSmashDamageBonus(float $fallDistance) : float{
		$bonus = 4 * min($fallDistance, 3.0);
		if($fallDistance > 3){
			$bonus += 2 * min($fallDistance - 3, 5.0);
		}
		if($fallDistance > 8){
			$bonus += $fallDistance - 8;
		}
		$density = $this->getEnchantmentLevel(VanillaEnchantments::DENSITY());
		if($density > 0){
			$bonus += 0.5 * $density * $fallDistance;
		}
		return $bonus;
	}

	/**
	 * Fraction of the victim's armor points that still applies against this mace (Breach: -15% per level).
	 */
	public function getArmorEffectiveness() : float{
		$breach = $this->getEnchantmentLevel(VanillaEnchantments::BREACH());
		return $breach > 0 ? max(0.0, 1 - 0.15 * $breach) : 1.0;
	}

	/**
	 * Effects of a successful smash hit: sound, area knockback around the victim, and Wind Burst.
	 * The attacker's fall distance must still hold the distance fallen before the hit.
	 */
	public function onSmashHit(Entity $attacker, Entity $victim) : void{
		$fallDistance = $attacker->getFallDistance();
		$heavy = $fallDistance > self::SMASH_HEAVY_FALL_DISTANCE;
		$world = $victim->getWorld();

		$victimPos = $victim->getPosition();
		$world->addSound($victimPos, new MaceSmashSound(
			!$victim->isOnGround() ? MaceSmashSound::AIR : ($heavy ? MaceSmashSound::HEAVY_GROUND : MaceSmashSound::GROUND)
		));

		$power = self::AREA_KNOCKBACK_POWER * ($heavy ? 2 : 1);
		$radius = self::AREA_KNOCKBACK_RADIUS;
		$bb = $victim->getBoundingBox()->expandedCopy($radius, $radius, $radius);
		foreach($world->getNearbyEntities($bb, $victim) as $entity){
			if(
				$entity === $attacker ||
				!$entity instanceof Living ||
				!$entity->isAlive() ||
				($entity instanceof Player && $entity->isSpectator())
			){
				continue;
			}
			$diff = $entity->getPosition()->subtractVector($victimPos);
			$distance = $diff->length();
			if($distance > $radius){
				continue;
			}
			$strength = ($radius - $distance) * $power;
			if($strength <= 0){
				continue;
			}
			$push = $distance > 0 ? $diff->multiply($strength / $distance) : $diff;
			$entity->setMotion($entity->getMotion()->add($push->x, self::AREA_KNOCKBACK_VERTICAL, $push->z));
		}

		$windBurst = $this->getEnchantmentLevel(VanillaEnchantments::WIND_BURST());
		if($windBurst > 0){
			(new WindExplosion($attacker->getPosition(), self::WIND_BURST_RADIUS, 1.15 + 0.35 * $windBurst, null, false))->explode();
		}

		//the smash counts as landing: fall damage is measured again from this height
		$attacker->resetFallDistance();
	}
}
