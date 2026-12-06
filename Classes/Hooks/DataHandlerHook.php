<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Hooks;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\OnlineMedia\Service\PreviewService;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Renews the preview image as soon as a custom thumbnail was added, replaced or removed,
 * otherwise the already processed preview images would stay in use.
 */
class DataHandlerHook
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ResourceFactory $resourceFactory,
        private readonly PreviewService $previewService
    ) {
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName -- name is defined by the TYPO3 hook
    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $referenceUids = [];
        foreach (array_keys($dataHandler->datamap['sys_file_reference'] ?? []) as $id) {
            $referenceUids[] = (int)($dataHandler->substNEWwithIDs[$id] ?? $id);
        }
        $this->refreshPreviews($referenceUids);
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName -- name is defined by the TYPO3 hook
    public function processCmdmap_afterFinish(DataHandler $dataHandler): void
    {
        $this->refreshPreviews(array_map('intval', array_keys($dataHandler->cmdmap['sys_file_reference'] ?? [])));
    }

    /**
     * @param int[] $referenceUids
     */
    protected function refreshPreviews(array $referenceUids): void
    {
        $referenceUids = array_filter($referenceUids);
        if ($referenceUids === []) {
            return;
        }

        // deleted references must be found as well
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $queryBuilder->getRestrictions()->removeAll();
        $metadataUids = $queryBuilder
            ->select('uid_foreign')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($referenceUids, Connection::PARAM_INT_ARRAY)
                ),
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter('sys_file_metadata')),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter('tiktok_custom_thumbnail'))
            )
            ->executeQuery()
            ->fetchFirstColumn();
        if ($metadataUids === []) {
            return;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_metadata');
        $queryBuilder->getRestrictions()->removeAll();
        $fileUids = $queryBuilder
            ->select('file')
            ->from('sys_file_metadata')
            ->where($queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter(array_map('intval', $metadataUids), Connection::PARAM_INT_ARRAY)
            ))
            ->executeQuery()
            ->fetchFirstColumn();

        foreach (array_unique($fileUids) as $fileUid) {
            $file = $this->resourceFactory->getFileObject((int)$fileUid);
            if ($file->getExtension() === 'tiktok') {
                $this->previewService->updatePreviewImage($file);
            }
        }
    }
}
