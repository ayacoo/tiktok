<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Tests\Unit\Form\Element;

use Ayacoo\Tiktok\Form\Element\OpenOnTiktokElement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\NodeFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class OpenOnTiktokElementTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('fileValueDataProvider')]
    public function resolveFileUidReadsAllFormEngineFormats(mixed $value, int $expected): void
    {
        $subject = new OpenOnTiktokElement(new NodeFactory(), []);
        $method = new \ReflectionMethod($subject, 'resolveFileUid');

        self::assertSame($expected, $method->invoke($subject, $value));
    }

    public static function fileValueDataProvider(): array
    {
        return [
            'list of strings' => [['sys_file_15'], 15],
            'list of items' => [[['table' => 'sys_file', 'uid' => 16]], 16],
            'plain uid' => [17, 17],
            'empty list' => [[], 0],
            'null' => [null, 0],
        ];
    }
}
