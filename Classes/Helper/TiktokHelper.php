<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Helper;

use TYPO3\CMS\Core\Resource\Exception\OnlineMediaAlreadyExistsException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\AbstractOEmbedHelper;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Tiktok helper class
 */
class TiktokHelper extends AbstractOEmbedHelper
{
    private const TIKTOK_URL = 'https://www.tiktok.com/';

    private const UNICODE_PATTERN = '/[\x00-\x1F\x80-\xFF]/';

    private const PLACEHOLDER_IMAGE = __DIR__ . '/../../Resources/Public/Images/Placeholder.jpg';

    protected function getOEmbedUrl($mediaId, $format = 'json')
    {
        return sprintf(
            self::TIKTOK_URL . 'oembed?url=' . self::TIKTOK_URL . 'video/%s',
            rawurlencode($mediaId)
        );
    }

    public function transformUrlToFile($url, Folder $targetFolder)
    {
        $videoId = null;
        $username = '';
        // Try to get the Tiktok code from given url.
        // - https://www.tiktok.com/@<username>/video/<code>?parameter # Share URL
        if (preg_match('%(?:.*)tiktok\.com\/@([a-z.\-_0-9]*)\/video\/([0-9]*)%i', $url, $match)) {
            $username = $match[1];
            $videoId = $match[2];
        }
        if ($videoId === null || $videoId === '' || $videoId === '0') {
            return null;
        }

        $file = $this->transformMediaIdToFile($videoId, $targetFolder, $this->extension);
        if ($username !== '') {
            $this->saveAuthor($file, $username);
        }

        return $file;
    }

    // oEmbed no longer names the author, so the entered URL is the only source
    protected function saveAuthor(File $file, string $username): void
    {
        $file->getMetaData()->add([
            'tiktok_username' => $username,
            'tiktok_author_url' => self::TIKTOK_URL . '@' . $username,
        ])->save();
    }

    /**
     * Transform mediaId to File
     *
     * We override the abstract function so that we can integrate our own handling for the title field
     *
     * @param string $mediaId
     * @param Folder $targetFolder
     * @param string $fileExtension
     * @return File
     * @throws OnlineMediaAlreadyExistsException
     */
    protected function transformMediaIdToFile($mediaId, Folder $targetFolder, $fileExtension)
    {
        $file = $this->findExistingFileByOnlineMediaId($mediaId, $targetFolder, $fileExtension);
        if ($file !== null) {
            throw new OnlineMediaAlreadyExistsException($file, 1695236851);
        }

        $fileName = $mediaId . '.' . $fileExtension;

        $oEmbed = $this->getOEmbedData($mediaId);
        $title = $this->handleTiktokTitle($oEmbed['title'] ?? '');
        if ($title !== '' && $title !== '0') {
            $fileName = $title . '.' . $fileExtension;
        }

        return $this->createNewFile($targetFolder, $fileName, $mediaId);
    }

    public function getPublicUrl(File $file)
    {
        $videoId = $this->getOnlineMediaId($file);

        $properties = $file->getProperties();
        $username = $properties['tiktok_username'] ?? '';

        return sprintf(self::TIKTOK_URL . '@' . $username . '/video/%s', rawurlencode($videoId));
    }

    /**
     * The custom thumbnail has its own field, so it is never touched by metadata updates
     */
    public function getCustomThumbnail(File $file): ?FileReference
    {
        $metaDataUid = (int)($file->getMetaData()['uid'] ?? 0);
        if ($metaDataUid === 0) {
            return null;
        }

        $references = GeneralUtility::makeInstance(FileRepository::class)
            ->findByRelation('sys_file_metadata', 'tiktok_custom_thumbnail', $metaDataUid);

        return $references[0] ?? null;
    }

    public function getPreviewImage(File $file)
    {
        $properties = $file->getProperties();
        $previewImageUrl = trim($properties['tiktok_thumbnail'] ?? '');
        $videoId = $this->getOnlineMediaId($file);

        $customThumbnail = $this->getCustomThumbnail($file);
        if ($customThumbnail !== null) {
            return $this->getCustomPreviewImage($customThumbnail, $videoId);
        }
        $this->removeCustomPreviewImages($videoId);

        // get preview from tiktok
        if ($previewImageUrl === '') {
            $oEmbed = $this->getOEmbedData($videoId);
            $previewImageUrl = $oEmbed['thumbnail_url'] ?? '';
        }

        $temporaryFileName = $this->getTempFolderPath() . $file->getExtension() . '_' . md5($videoId) . '.jpg';
        $previewImage = $previewImageUrl !== '' ? GeneralUtility::getUrl($previewImageUrl) : false;

        if (is_string($previewImage) && $previewImage !== '') {
            file_put_contents($temporaryFileName, $previewImage);
            GeneralUtility::fixPermissions($temporaryFileName);
        } elseif (!is_file($temporaryFileName) || filesize($temporaryFileName) === 0) {
            copy(self::PLACEHOLDER_IMAGE, $temporaryFileName);
            GeneralUtility::fixPermissions($temporaryFileName);
        }

        return $temporaryFileName;
    }

    protected function getCustomPreviewImage(FileReference $customThumbnail, string $videoId): string
    {
        // the checksum in the name makes a replaced image visible without further cleanup
        $fileName = substr($customThumbnail->getSha1(), 0, 12) . '.' . $customThumbnail->getExtension();
        $temporaryFileName = $this->getCustomPreviewPrefix($videoId) . $fileName;

        if (!is_file($temporaryFileName)) {
            $this->removeCustomPreviewImages($videoId);
            copy($customThumbnail->getForLocalProcessing(false), $temporaryFileName);
            GeneralUtility::fixPermissions($temporaryFileName);
        }

        return $temporaryFileName;
    }

    protected function getCustomPreviewPrefix(string $videoId): string
    {
        return $this->getTempFolderPath() . 'tiktok_custom_' . md5($videoId) . '_';
    }

    protected function removeCustomPreviewImages(string $videoId): void
    {
        $outdatedFiles = glob($this->getCustomPreviewPrefix($videoId) . '*');
        foreach (is_array($outdatedFiles) ? $outdatedFiles : [] as $outdatedFile) {
            unlink($outdatedFile);
        }
    }

    /**
     * Get meta data for OnlineMedia item
     * Using the meta data from oEmbed
     *
     * Only delivered values are returned, so existing metadata is never emptied.
     *
     * @param File $file
     * @return array with metadata
     */
    public function getMetaData(File $file)
    {
        $oEmbed = $this->getOEmbedData($this->getOnlineMediaId($file));
        if ($oEmbed === null) {
            return [];
        }

        $authorUrl = (string)($oEmbed['author_url'] ?? '');
        $metaData = [
            'width' => (int)($oEmbed['width'] ?? 0),
            'height' => (int)($oEmbed['height'] ?? 0),
            'title' => $this->handleTiktokTitle($oEmbed['title'] ?? ''),
            'author' => $oEmbed['author_name'] ?? '',
            'tiktok_html' => preg_replace(self::UNICODE_PATTERN, '', $oEmbed['html'] ?? ''),
            'tiktok_thumbnail' => $oEmbed['thumbnail_url'] ?? '',
            'tiktok_author_url' => $authorUrl,
            'tiktok_username' => str_replace(self::TIKTOK_URL . '@', '', $authorUrl),
        ];

        return array_filter($metaData);
    }

    /**
     * @param string $title
     * @return string
     */
    protected function handleTiktokTitle(string $title): string
    {
        $title = preg_replace(self::UNICODE_PATTERN, '', $title);
        return trim(mb_substr(strip_tags($title), 0, 100));
    }
}
