<?php

declare(strict_types=1);

namespace kim\present\smeltingaccelerator\tests;

use kim\present\configreader\ConfigReader;
use kim\present\smeltingaccelerator\Settings;
use pocketmine\crafting\FurnaceType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase{

    public function testDefaults() : void{
        $settings = Settings::parse(ConfigReader::fromArray([]));
        self::assertSame(["furnace" => 2.0, "blast-furnace" => 2.0, "smoker" => 2.0], $settings->accelerateMultipliers);
        self::assertSame(5, $settings->updateDelay);
    }

    public function testDefaultConfigFile() : void{
        $data = (new \pocketmine\utils\Config(dirname(__DIR__) . '/resources/config.yml', \pocketmine\utils\Config::YAML))->getAll();
        $settings = Settings::parse(ConfigReader::fromArray($data));
        self::assertSame(["furnace" => 2.0, "blast-furnace" => 2.0, "smoker" => 2.0], $settings->accelerateMultipliers);
        self::assertSame(5, $settings->updateDelay);
    }

    /** @return iterable<string, array{array<string, mixed>, float, int}> */
    public static function validProvider() : iterable{
        yield 'multiplier and seconds' => [["accelerate-multiplier" => 4, "update-delay" => 1], 4.0, 20];
        yield 'float seconds' => [["accelerate-multiplier" => 3, "update-delay" => 0.5], 3.0, 10];
        yield 'numeric strings' => [["accelerate-multiplier" => "3", "update-delay" => "0.1"], 3.0, 2];
        yield 'decimal multiplier' => [["accelerate-multiplier" => 1.5], 1.5, 5];
        yield 'not accelerated' => [["accelerate-multiplier" => 1], 1.0, 5];
        yield 'rounded up to a tick' => [["update-delay" => 0.01], 2.0, 1];
        yield 'rounded up' => [["update-delay" => 0.06], 2.0, 2];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('validProvider')]
    public function testValid(array $data, float $multiplier, int $delay) : void{
        $reader = ConfigReader::fromArray($data);
        $settings = Settings::parse($reader);
        foreach(Settings::FURNACE_TYPE_KEYS as $type){
            self::assertSame($multiplier, $settings->getAccelerateMultiplier($type));
        }
        self::assertSame($delay, $settings->updateDelay);
        self::assertSame([], $reader->getWarnings());
    }

    public function testMultiplierOfEachFurnaceType() : void{
        $settings = Settings::parse(ConfigReader::fromArray(["accelerate-multiplier" => ["furnace" => 1.5, "smoker" => "3"]]));
        self::assertSame(1.5, $settings->getAccelerateMultiplier(FurnaceType::FURNACE));
        self::assertSame(2.0, $settings->getAccelerateMultiplier(FurnaceType::BLAST_FURNACE));
        self::assertSame(3.0, $settings->getAccelerateMultiplier(FurnaceType::SMOKER));
        self::assertSame(1.0, $settings->getAccelerateMultiplier(FurnaceType::CAMPFIRE));
    }

    public function testMultiplierBelowOneOfFurnaceTypeIsClamped() : void{
        $reader = ConfigReader::fromArray(["accelerate-multiplier" => ["blast-furnace" => 0.5]]);
        $settings = Settings::parse($reader);
        self::assertSame(1.0, $settings->getAccelerateMultiplier(FurnaceType::BLAST_FURNACE));
        self::assertSame(2.0, $settings->getAccelerateMultiplier(FurnaceType::FURNACE));
        self::assertCount(1, $reader->getWarnings());
        self::assertStringContainsString("accelerate-multiplier.blast-furnace", $reader->getWarnings()[0]);
    }

    /** @return iterable<string, array{mixed, float}> */
    public static function invalidMultiplierProvider() : iterable{
        yield 'below one' => [0.9, 1.0];
        yield 'zero' => [0, 1.0];
        yield 'negative' => [-3, 1.0];
        yield 'text' => ["fast", 2.0];
    }

    #[DataProvider('invalidMultiplierProvider')]
    public function testInvalidMultiplierFallsBackWithWarning(mixed $multiplier, float $expected) : void{
        $reader = ConfigReader::fromArray(["accelerate-multiplier" => $multiplier]);
        $settings = Settings::parse($reader);
        foreach(Settings::FURNACE_TYPE_KEYS as $type){
            self::assertSame($expected, $settings->getAccelerateMultiplier($type));
        }
        self::assertCount(1, $reader->getWarnings());
    }

    /** @return iterable<string, array{mixed, int}> */
    public static function invalidDelayProvider() : iterable{
        yield 'zero' => [0, 1];
        yield 'negative' => [-1.5, 1];
        yield 'text' => ["slow", 5];
        yield 'array' => [[1], 5];
    }

    #[DataProvider('invalidDelayProvider')]
    public function testInvalidDelayFallsBackWithWarning(mixed $delay, int $expected) : void{
        $reader = ConfigReader::fromArray(["update-delay" => $delay]);
        $settings = Settings::parse($reader);
        self::assertSame($expected, $settings->updateDelay);
        self::assertCount(1, $reader->getWarnings());
    }

    public function testShowParticlesDefaultsToTrue() : void{
        self::assertTrue(Settings::parse(ConfigReader::fromArray([]))->showParticles);
    }

    public function testShowParticlesCanBeTurnedOff() : void{
        $reader = ConfigReader::fromArray(["show-particles" => false]);
        self::assertFalse(Settings::parse($reader)->showParticles);
        self::assertSame([], $reader->getWarnings());
    }

    public function testInvalidShowParticlesFallsBackWithWarning() : void{
        $reader = ConfigReader::fromArray(["show-particles" => "maybe"]);
        self::assertTrue(Settings::parse($reader)->showParticles);
        self::assertCount(1, $reader->getWarnings());
    }
}
