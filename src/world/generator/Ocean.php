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

namespace pocketmine\world\generator;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\data\bedrock\BiomeIds;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\World;

/**
 * Flat ocean: one layer of bedrock at the bottom of the world, stone up to Y=30, sand up to Y=40 and water up to
 * sea level.
 */
class Ocean extends Generator{
	public const STONE_TOP = 30;
	public const SAND_TOP = 40;
	public const WATER_TOP = 62;

	/**
	 * Every chunk is identical, so the subchunks are built once and cloned into each new chunk.
	 *
	 * @var SubChunk[]
	 * @phpstan-var array<int, SubChunk>
	 */
	private array $subChunks = [];

	public function __construct(int $seed, string $preset){
		parent::__construct($seed, $preset);

		$bedrock = VanillaBlocks::BEDROCK()->getStateId();
		$stone = VanillaBlocks::STONE()->getStateId();
		$sand = VanillaBlocks::SAND()->getStateId();
		$water = VanillaBlocks::WATER()->getStateId();

		$biomes = new PalettedBlockArray(BiomeIds::OCEAN);

		for($subY = Chunk::MIN_SUBCHUNK_INDEX; $subY <= Chunk::MAX_SUBCHUNK_INDEX; $subY++){
			$baseY = $subY << SubChunk::COORD_BIT_SIZE;
			if($baseY > self::WATER_TOP){
				$this->subChunks[$subY] = new SubChunk(Block::EMPTY_STATE_ID, [], clone $biomes);
				continue;
			}

			$blocks = new PalettedBlockArray(Block::EMPTY_STATE_ID);
			for($y = 0; $y < SubChunk::EDGE_LENGTH; $y++){
				$state = self::getStateAt($baseY + $y, $bedrock, $stone, $sand, $water);
				if($state === null){
					continue;
				}
				for($x = 0; $x < SubChunk::EDGE_LENGTH; $x++){
					for($z = 0; $z < SubChunk::EDGE_LENGTH; $z++){
						$blocks->set($x, $y, $z, $state);
					}
				}
			}
			$this->subChunks[$subY] = new SubChunk(Block::EMPTY_STATE_ID, [$blocks], clone $biomes);
		}
	}

	private static function getStateAt(int $y, int $bedrock, int $stone, int $sand, int $water) : ?int{
		return match(true){
			$y === World::Y_MIN => $bedrock,
			$y <= self::STONE_TOP => $stone,
			$y <= self::SAND_TOP => $sand,
			$y <= self::WATER_TOP => $water,
			default => null
		};
	}

	public function generateChunk(ChunkManager $world, int $chunkX, int $chunkZ) : void{
		$chunk = new Chunk([], false);
		foreach($this->subChunks as $y => $subChunk){
			$chunk->setSubChunk($y, clone $subChunk);
		}
		$world->setChunk($chunkX, $chunkZ, $chunk);
	}

	public function populateChunk(ChunkManager $world, int $chunkX, int $chunkZ) : void{
		//NOOP
	}
}
