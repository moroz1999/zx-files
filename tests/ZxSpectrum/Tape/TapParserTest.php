<?php

declare(strict_types=1);

namespace ZxFiles\Tests\ZxSpectrum\Tape;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZxFiles\ZxSpectrum\Tape\TapParser;
use ZxFiles\Tests\SampleFiles;

#[CoversClass(TapParser::class)]
final class TapParserTest extends TestCase
{
    public function testParsesAirwolf(): void
    {
        $container = (new TapParser())->parse(SampleFiles::binary('AIRWOLF1.TAP'));

        self::assertCount(5, $container->files());
    }

    #[DataProvider('airwolfFiles')]
    public function testAirwolfFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TapParser())->parse(SampleFiles::binary('AIRWOLF1.TAP'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function airwolfFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '12ad0292f9d8e97167cf3e755e08b79c', 'fullName' => 'Airwolf.B', 'size' => 100],
            ['index' => 1, 'md5' => '9c793b19d691fadc5edf1518f8735fcf', 'fullName' => 'Dilk.C', 'size' => 59],
            ['index' => 2, 'md5' => 'f850bca629d61012d86d422af9249481', 'fullName' => 'data01', 'size' => 6912],
            ['index' => 3, 'md5' => '000be0aadcf35292733e4bde06c3f1a5', 'fullName' => 'data02', 'size' => 41535],
            ['index' => 4, 'md5' => '74d7df2e5331b946a58bbca2f4276c0d', 'fullName' => 'data03', 'size' => 256],
        ];
    }

    public function testParsesDragonsLair(): void
    {
        $container = (new TapParser())->parse(SampleFiles::binary('Dragon\'s Lair 2 (Erbe).tap'));

        self::assertCount(18, $container->files());
    }

    #[DataProvider('dragonsLairFiles')]
    public function testDragonsLairFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TapParser())->parse(SampleFiles::binary('Dragon\'s Lair 2 (Erbe).tap'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function dragonsLairFiles(): array
    {
        return [
            ['index' => 0, 'md5' => '3fa176d602982a4e0d81d303f449cafc', 'fullName' => 'ESCAPE.B', 'size' => 425],
            ['index' => 1, 'md5' => 'e7ec3d280ee222fd2a273044eaa03767', 'fullName' => '$.C', 'size' => 6912],
            ['index' => 2, 'md5' => '9e688c58a5487b8eaf69c9e1005ad0bf', 'fullName' => 'data01', 'size' => 1],
            ['index' => 3, 'md5' => 'ac69577e1189586a7c9e3b099dbfb5c1', 'fullName' => 'data02', 'size' => 19200],
            ['index' => 4, 'md5' => '25710ef2a64cb7b55db56279603afb3d', 'fullName' => 'data03', 'size' => 3],
            ['index' => 5, 'md5' => '2d38cbd47d448556c247b878d9cf61b5', 'fullName' => 'data04', 'size' => 5382],
            ['index' => 6, 'md5' => '653232d925c78be03b63a1baa265b95b', 'fullName' => 'data05', 'size' => 3],
            ['index' => 7, 'md5' => '86c108d2d044684e48c799f39188eb56', 'fullName' => 'data06', 'size' => 15360],
            ['index' => 8, 'md5' => '9290415a55df93ecd1e0f3765313cc4e', 'fullName' => 'data07', 'size' => 3],
            ['index' => 9, 'md5' => '51e4d641e547269aa68f80c2e9ed9492', 'fullName' => 'data08', 'size' => 9000],
            ['index' => 10, 'md5' => '41706984b00319c3a044dafd6507d5fc', 'fullName' => 'data09', 'size' => 3],
            ['index' => 11, 'md5' => 'cd2acd41e19049d8a90492c6ff67fd7a', 'fullName' => 'data10', 'size' => 9210],
            ['index' => 12, 'md5' => '01e35b55cf560f49380912055c650b81', 'fullName' => 'data11', 'size' => 3],
            ['index' => 13, 'md5' => '072a272a3bbae53ac4d7e61654899b86', 'fullName' => 'data12', 'size' => 13810],
            ['index' => 14, 'md5' => 'ee791f5726978694f280e1100df6d9b3', 'fullName' => 'data13', 'size' => 3],
            ['index' => 15, 'md5' => 'ecce473eda9d2d6bba1f4b65089f420a', 'fullName' => 'data14', 'size' => 6930],
            ['index' => 16, 'md5' => '27f61d059e8f7c400ae29fbd2f74ebae', 'fullName' => 'data15', 'size' => 3],
            ['index' => 17, 'md5' => 'a9e3d837f34c49370c146ad9a2f2ab8c', 'fullName' => 'data16', 'size' => 10320],
        ];
    }

    public function testParsesRickDangerous(): void
    {
        $container = (new TapParser())->parse(SampleFiles::binary('Rick+Dangerous.tap'));

        self::assertCount(4, $container->files());
    }

    #[DataProvider('rickDangerousFiles')]
    public function testRickDangerousFile(int $index, string $md5, string $fullName, int $size): void
    {
        $file = (new TapParser())->parse(SampleFiles::binary('Rick+Dangerous.tap'))->files()[$index];

        self::assertSame($fullName, $file->fullName);
        self::assertSame($size, $file->size);
        self::assertSame($md5, md5($file->contents()));
    }

    /**
     * @return list<array{index: int, md5: string, fullName: string, size: int}>
     */
    public static function rickDangerousFiles(): array
    {
        return [
            ['index' => 0, 'md5' => 'a427886031af6649d81f670ac9c27881', 'fullName' => 'RICK_DAN.B', 'size' => 415],
            ['index' => 1, 'md5' => '9b6281794aa49407797525a8f0f9d991', 'fullName' => 'RICK_DAN.1.C', 'size' => 38907],
            ['index' => 2, 'md5' => '154587720b4280056d7330923414f44a', 'fullName' => 'RICK_DAN.2.C', 'size' => 227],
            ['index' => 3, 'md5' => 'd41d8cd98f00b204e9800998ecf8427e', 'fullName' => 'data01', 'size' => 310],
        ];
    }
}
