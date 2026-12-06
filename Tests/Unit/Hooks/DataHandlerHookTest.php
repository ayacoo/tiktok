<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Tests\Unit\Hooks;

use Ayacoo\Tiktok\Hooks\DataHandlerHook;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\OnlineMedia\Service\PreviewService;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class DataHandlerHookTest extends UnitTestCase
{
    #[Test]
    public function unrelatedOperationsDoNotTouchTheDatabase(): void
    {
        $connectionPool = $this->createMock(ConnectionPool::class);
        $connectionPool->expects(self::never())->method('getQueryBuilderForTable');
        $subject = new DataHandlerHook(
            $connectionPool,
            $this->createMock(ResourceFactory::class),
            $this->createMock(PreviewService::class)
        );

        $dataHandler = $this->createMock(DataHandler::class);
        $dataHandler->datamap = ['tt_content' => [1 => ['header' => 'x']]];
        $dataHandler->cmdmap = [];

        $subject->processDatamap_afterAllOperations($dataHandler);
        $subject->processCmdmap_afterFinish($dataHandler);
    }
}
