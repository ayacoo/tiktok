<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Tests\Unit\Crawler;

use Ayacoo\Tiktok\Crawler\TiktokValidator;
use Ayacoo\VideoValidator\Service\Validator\AbstractVideoValidator;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TiktokValidatorTest extends UnitTestCase
{
    private TiktokValidator $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new TiktokValidator('tiktok');
    }

    #[Test]
    public function isAbstractVideoValidator(): void
    {
        self::assertInstanceOf(AbstractVideoValidator::class, $this->subject);
    }

    #[Test]
    public function getOEmbedUrlReturnsUrl(): void
    {
        $mediaId = '123456';
        $expectedUrl = 'https://www.tiktok.com/oembed?url=https://www.tiktok.com/video/123456';
        self::assertSame($expectedUrl, $this->subject->getOEmbedUrl($mediaId));
    }

    #[Test]
    public function getOEmbedUrlIgnoresFormat(): void
    {
        $mediaId = '123456';
        self::assertSame(
            $this->subject->getOEmbedUrl($mediaId),
            $this->subject->getOEmbedUrl($mediaId, 'xml')
        );
    }

    #[Test]
    public function buildUrlWithoutPriorGetOnlineMediaIdOmitsUsername(): void
    {
        $mediaId = '123456';
        self::assertSame('https://www.tiktok.com/@/video/123456', $this->subject->buildUrl($mediaId));
    }

    #[Test]
    public function getOnlineMediaIdCapturesUsernameForBuildUrl(): void
    {
        $fileMock = $this->getMockBuilder(File::class)
            ->onlyMethods(['getUid', 'getSize', 'getContents', 'getProperty'])
            ->disableOriginalConstructor()
            ->getMock();
        $fileMock->method('getUid')->willReturn(1);
        $fileMock->method('getSize')->willReturn(6);
        $fileMock->method('getContents')->willReturn('123456');
        $fileMock->method('getProperty')->with('tiktok_username')->willReturn('arminvanbuuren');

        $mediaId = $this->subject->getOnlineMediaId($fileMock);

        self::assertSame('123456', $mediaId);
        self::assertSame(
            'https://www.tiktok.com/@arminvanbuuren/video/123456',
            $this->subject->buildUrl($mediaId)
        );
    }
}
