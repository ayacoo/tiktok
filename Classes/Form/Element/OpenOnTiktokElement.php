<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Form\Element;

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * renderType "tiktokOpenButton": a button that opens the video on TikTok in a new window,
 * like the "Show" button of the file info modal.
 */
class OpenOnTiktokElement extends AbstractFormElement
{
    private const LANGUAGE_FILE = 'LLL:EXT:tiktok/Resources/Private/Language/locallang_db.xlf:';

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $url = $this->getVideoUrl();
        if ($url === '') {
            return $resultArray;
        }

        $languageService = $this->getLanguageService();
        $icon = GeneralUtility::makeInstance(IconFactory::class)->getIcon('actions-document-view', IconSize::SMALL);

        $html = [];
        $html[] = '<div class="formengine-field-item t3js-formengine-field-item">';
        $html[] = '<a class="btn btn-default" href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener noreferrer"'
            . ' title="' . htmlspecialchars($languageService->sL(self::LANGUAGE_FILE . 'sys_file_metadata.tiktok_open.title')) . '">';
        $html[] = $icon->render() . ' ' . htmlspecialchars($languageService->sL(self::LANGUAGE_FILE . 'sys_file_metadata.tiktok_open'));
        $html[] = '</a>';
        $html[] = '</div>';

        $resultArray['html'] = $this->wrapWithFieldsetAndLegend(implode(LF, $html));
        return $resultArray;
    }

    protected function getVideoUrl(): string
    {
        $fileUid = $this->resolveFileUid($this->data['databaseRow']['file'] ?? null);
        if ($fileUid === 0) {
            return '';
        }

        try {
            $url = (string)GeneralUtility::makeInstance(ResourceFactory::class)->getFileObject($fileUid)->getPublicUrl();
        } catch (\Exception) {
            return '';
        }

        return str_starts_with($url, 'https://www.tiktok.com/') ? $url : '';
    }

    protected function resolveFileUid(mixed $value): int
    {
        if (is_array($value)) {
            $value = reset($value);
            $value = is_array($value) ? ($value['uid'] ?? 0) : $value;
        }

        return preg_match('/(\d+)$/', (string)$value, $match) === 1 ? (int)$match[1] : 0;
    }
}
