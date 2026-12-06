<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Tests\Unit\Rendering;

use Ayacoo\Tiktok\Helper\TiktokHelper;
use Ayacoo\Tiktok\Rendering\TiktokRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Rendering\FileRendererInterface;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManager;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TiktokRendererTest extends UnitTestCase
{
    private TiktokRenderer $subject;

    protected bool $resetSingletonInstances = true;

    protected function setUp(): void
    {
        parent::setUp();

        $eventDispatcherMock = $this->getMockBuilder(EventDispatcherInterface::class)->getMock();

        $configurationManagerMock = $this->getMockBuilder(ConfigurationManager::class)
            ->onlyMethods(['getConfiguration'])
            ->disableOriginalConstructor()
            ->getMock();

        $this->subject = new TiktokRenderer($eventDispatcherMock, $configurationManagerMock);
    }

    #[Test]
    public function hasFileRendererInterface(): void
    {
        self::assertInstanceOf(FileRendererInterface::class, $this->subject);
    }

    #[Test]
    public function canRenderWithMatchingMimeTypeReturnsTrue(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['fal']['onlineMediaHelpers']['tiktok'] = TiktokHelper::class;

        $fileResourceMock = $this->createMock(File::class);
        $fileResourceMock->expects(self::any())->method('getMimeType')->willReturn('video/tiktok');
        $fileResourceMock->expects(self::any())->method('getExtension')->willReturn('tiktok');

        $result = $this->subject->canRender($fileResourceMock);
        self::assertTrue($result);
    }

    #[Test]
    public function canRenderWithMatchingMimeTypeReturnsFalse(): void
    {
        $fileResourceMock = $this->createMock(File::class);
        $fileResourceMock->expects(self::any())->method('getMimeType')->willReturn('video/youtube');
        $fileResourceMock->expects(self::any())->method('getExtension')->willReturn('youtube');

        $result = $this->subject->canRender($fileResourceMock);
        self::assertFalse($result);
    }

    #[Test]
    #[DataProvider('getPrivacySettingWithExistingConfigReturnsBooleanDataProvider')]
    public function getPrivacySettingWithExistingConfigReturnsBoolean(array $pluginConfig, bool $expected)
    {
        $eventDispatcherMock = $this->getMockBuilder(EventDispatcherInterface::class)->getMock();

        $configurationManagerMock = $this->getMockBuilder(ConfigurationManager::class)
            ->onlyMethods(['getConfiguration'])
            ->disableOriginalConstructor()
            ->getMock();

        $configurationManagerMock
            ->expects(self::atLeastOnce())
            ->method('getConfiguration')
            ->with(ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT)
            ->willReturn($pluginConfig);

        $subject = new TiktokRenderer($eventDispatcherMock, $configurationManagerMock);

        $params = [];
        $methodName = 'getPrivacySetting';
        $result = $this->buildReflectionForProtectedFunction($methodName, $params, $subject);

        self::assertEquals($expected, $result);
    }

    public static function getPrivacySettingWithExistingConfigReturnsBooleanDataProvider(): array
    {
        return [
            'Privacy setting true' => [
                [
                    'plugin.' => [
                        'tx_tiktok.' => [
                            'settings.' => [
                                'privacy' => true,
                            ],
                        ],
                    ],
                ],
                true,
            ],
            'Privacy setting false' => [
                [
                    'plugin.' => [
                        'tx_tiktok.' => [
                            'settings.' => [
                                'privacy' => false,
                            ],
                        ],
                    ],
                ],
                false,
            ],
            'Privacy setting non-existing' => [
                [],
                false,
            ],
        ];
    }

    #[Test]
    public function renderReturnsEmbedPlayerIframe(): void
    {
        $subject = $this->createRenderer(false, '123456');

        $result = $subject->render($this->createMock(File::class), 100, 100);

        self::assertStringStartsWith(
            '<iframe src="https://www.tiktok.com/player/v1/123456?music_info=1&amp;description=1"',
            $result
        );
        self::assertStringNotContainsString('autoplay', $result);
    }

    #[Test]
    public function renderWithPrivacyTrueUsesDataSrc(): void
    {
        $subject = $this->createRenderer(true, '123456');

        $result = $subject->render($this->createMock(File::class), 100, 100);

        self::assertStringStartsWith('<iframe data-name="script-tiktok" data-src="https://www.tiktok.com/', $result);
        self::assertStringNotContainsString(' src=', $result);
    }

    #[Test]
    public function renderWithInvalidVideoIdReturnsEmptyString(): void
    {
        $subject = $this->createRenderer(false, '"><script>');

        $result = $subject->render($this->createMock(File::class), 100, 100);

        self::assertSame('', $result);
    }

    private function createRenderer(bool $privacy, string $videoId): TiktokRenderer
    {
        $eventDispatcherMock = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcherMock->method('dispatch')->willReturnArgument(0);

        $configurationManagerMock = $this->getMockBuilder(ConfigurationManager::class)
            ->onlyMethods(['getConfiguration'])
            ->disableOriginalConstructor()
            ->getMock();
        $configurationManagerMock->method('getConfiguration')->willReturn(
            ['plugin.' => ['tx_tiktok.' => ['settings.' => ['privacy' => $privacy]]]]
        );

        $helperMock = $this->createMock(TiktokHelper::class);
        $helperMock->method('getOnlineMediaId')->willReturn($videoId);

        $subject = new TiktokRenderer($eventDispatcherMock, $configurationManagerMock);
        (new \ReflectionProperty($subject, 'onlineMediaHelper'))->setValue($subject, $helperMock);

        return $subject;
    }

    protected function buildReflectionForProtectedFunction(
        string $methodName,
        array $params,
        TiktokRenderer $subject
    ): mixed {
        $reflectionCalendar = new \ReflectionClass($subject);
        $method = $reflectionCalendar->getMethod($methodName);
        return $method->invokeArgs($subject, $params);
    }
}
