<?php

declare(strict_types=1);

namespace kim\present\smeltingaccelerator\tests;

use kim\present\smeltingaccelerator\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase{

    public function testDefaults() : void{
        $settings = Settings::parse([]);
        self::assertSame(2, $settings->accelerateMultiplier);
        self::assertSame(5, $settings->updateDelay);
    }

    public function testDefaultConfigFile() : void{
        $data = (new \pocketmine\utils\Config(dirname(__DIR__) . '/resources/config.yml', \pocketmine\utils\Config::YAML))->getAll();
        $settings = Settings::parse($data);
        self::assertSame(2, $settings->accelerateMultiplier);
        self::assertSame(5, $settings->updateDelay);
    }

    /** @return iterable<string, array{array<string, mixed>, int, int}> */
    public static function validProvider() : iterable{
        yield 'multiplier and seconds' => [["accelerate-multiplier" => 4, "update-delay" => 1], 4, 20];
        yield 'float seconds' => [["accelerate-multiplier" => 3, "update-delay" => 0.5], 3, 10];
        yield 'numeric strings' => [["accelerate-multiplier" => "3", "update-delay" => "0.1"], 3, 2];
        yield 'rounded up to a tick' => [["update-delay" => 0.01], 2, 1];
        yield 'rounded up' => [["update-delay" => 0.06], 2, 2];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('validProvider')]
    public function testValid(array $data, int $multiplier, int $delay) : void{
        $warnings = [];
        $settings = Settings::parse($data, $warnings);
        self::assertSame($multiplier, $settings->accelerateMultiplier);
        self::assertSame($delay, $settings->updateDelay);
        self::assertSame([], $warnings);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidMultiplierProvider() : iterable{
        yield 'one' => [1];
        yield 'zero' => [0];
        yield 'negative' => [-3];
        yield 'text' => ["fast"];
        yield 'array' => [[2]];
    }

    #[DataProvider('invalidMultiplierProvider')]
    public function testInvalidMultiplierThrows(mixed $multiplier) : void{
        $this->expectException(\InvalidArgumentException::class);
        Settings::parse(["accelerate-multiplier" => $multiplier]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidDelayProvider() : iterable{
        yield 'zero' => [0];
        yield 'negative' => [-1.5];
        yield 'text' => ["slow"];
        yield 'array' => [[1]];
    }

    #[DataProvider('invalidDelayProvider')]
    public function testInvalidDelayFallsBackWithWarning(mixed $delay) : void{
        $warnings = [];
        $settings = Settings::parse(["update-delay" => $delay], $warnings);
        self::assertSame(1, $settings->updateDelay);
        self::assertCount(1, $warnings);
    }
}
