<?php

declare(strict_types=1);

namespace Ayacoo\Tiktok\Rendering;

use Ayacoo\Tiktok\Event\ModifyTiktokOutputEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperInterface;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;
use TYPO3\CMS\Core\Resource\Rendering\FileRendererInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManager;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;

/**
 * Tiktok renderer class
 */
class TiktokRenderer implements FileRendererInterface
{
    private const PLAYER_URL = 'https://www.tiktok.com/player/v1/%s?music_info=1&description=1';

    /**
     * @var OnlineMediaHelperInterface|false
     */
    protected $onlineMediaHelper;

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ConfigurationManager $configurationManager
    ) {
    }

    /**
     * Returns the priority of the renderer
     * This way it is possible to define/overrule a renderer
     * for a specific file type/context.
     * For example create a video renderer for a certain storage/driver type.
     * Should be between 1 and 100, 100 is more important than 1
     *
     * @return int
     */
    public function getPriority()
    {
        return 1;
    }

    /**
     * Check if given File(Reference) can be rendered
     *
     * @param FileInterface $file File of FileReference to render
     * @return bool
     */
    public function canRender(FileInterface $file)
    {
        return ($file->getMimeType() === 'video/tiktok' || $file->getExtension() === 'tiktok') &&
            $this->getOnlineMediaHelper($file) !== false;
    }

    public function render(FileInterface $file, $width, $height, array $options = [])
    {
        $output = $this->buildPlayerHtml($file);

        $modifyTiktokOutputEvent = $this->eventDispatcher->dispatch(
            new ModifyTiktokOutputEvent($output)
        );
        return $modifyTiktokOutputEvent->getOutput();
    }

    protected function buildPlayerHtml(FileInterface $file): string
    {
        $orgFile = $file instanceof FileReference ? $file->getOriginalFile() : $file;
        $helper = $this->getOnlineMediaHelper($file);
        if (!$orgFile instanceof File || $helper === false) {
            return '';
        }

        $videoId = $helper->getOnlineMediaId($orgFile);
        if (!ctype_digit($videoId)) {
            return '';
        }

        $srcAttribute = $this->getPrivacySetting() ? 'data-name="script-tiktok" data-src' : 'src';
        $title = (string)$file->getProperty('title');

        return sprintf(
            '<iframe %s="%s" title="%s" width="325" height="578" style="max-width:100%%;border:0" '
            . 'allow="encrypted-media; fullscreen; picture-in-picture; web-share" '
            . 'allowfullscreen loading="lazy"></iframe>',
            $srcAttribute,
            htmlspecialchars(sprintf(self::PLAYER_URL, $videoId)),
            htmlspecialchars($title !== '' ? $title : 'TikTok video')
        );
    }

    /**
     * Get online media helper
     *
     * @param FileInterface $file
     * @return false|OnlineMediaHelperInterface
     */
    protected function getOnlineMediaHelper(FileInterface $file)
    {
        if ($this->onlineMediaHelper === null) {
            $orgFile = $file;
            if ($orgFile instanceof FileReference) {
                $orgFile = $orgFile->getOriginalFile();
            }
            if ($orgFile instanceof File) {
                $this->onlineMediaHelper = GeneralUtility::makeInstance(OnlineMediaHelperRegistry::class)
                    ->getOnlineMediaHelper($orgFile);
            } else {
                $this->onlineMediaHelper = false;
            }
        }
        return $this->onlineMediaHelper;
    }

    /**
     * @return bool
     */
    protected function getPrivacySetting(): bool
    {
        try {
            $privacy = false;
            $extbaseFrameworkConfiguration = $this->configurationManager->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT
            );
            $extSettings = $extbaseFrameworkConfiguration['plugin.']['tx_tiktok.']['settings.'] ?? null;
            if (is_array($extSettings)) {
                $privacy = (bool)($extSettings['privacy'] ?? false);
            }
            return $privacy;
        } catch (NoServerRequestGivenException $e) {
            return false;
        }
    }
}
