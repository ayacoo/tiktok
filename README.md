# TYPO3 Extension tiktok

## 1 Features

* Tiktok videos can be created as a file in the TYPO3 file list
* Tiktok videos can be used and output with the text with media element
* Update metadata via command
* A button in the metadata opens the video on TikTok in a new window, e.g. to
  copy the title
* A custom thumbnail can be stored per video

## 2 Usage

### 2.1 Installation

#### Installation using Composer

The recommended way to install the extension is using Composer.

Run the following command within your [Composer][1] based TYPO3 project:

```
composer require ayacoo/tiktok
```

### 2.2 TypoScript settings

#### Privacy

With `plugin.tx_tiktok.settings.privacy = 1` you can ensure that the IFrame is
built with
data-src instead of src. If you need more options to influence the HTML, you can
use a PSR-14 event.

### 2.3 Hints

#### Emojis

For better compatibility, emojis are removed from the title or description.

#### Output

The output is an iframe of the TikTok [Embed Player][4], built from the video
ID. The HTML stored in `tiktok_html` is no longer used for the output.

#### Why information is missing

TikTok's oEmbed interface (documented as "Embed Videos") no longer delivers
`title`, `author_name`, `author_url` and `thumbnail_url` for videos. The
response only contains the embed `html`, `width` and `height` (checked in
December 2026). TikTok also announces in its documentation that Embed Videos
"will be deprecated soon" and recommends the Embed Player for new
integrations, which is why the output was switched to it. The Embed Player
delivers no metadata at all.

As far as we can see, TikTok offers no official way to get the thumbnail of
an arbitrary public video. The Display API has a `cover_image_url`, but it only
works for videos of the authorizing user and the link is valid for 6 hours
only. Therefore:

* **Username**: is taken from the URL that is entered when the video is
  created. For records created earlier it stays as it is.
* **Title**: is no longer filled automatically (the file name is the video ID).
  Use the "Show on TikTok" button in the metadata to open the video and copy the
  title. Existing titles are never overwritten with empty values by a metadata
  update.
* **Thumbnail**: the backend shows the custom thumbnail, otherwise the stored
  TikTok thumbnail of older records, otherwise a placeholder. The thumbnail
  stored by older versions is a temporary link of TikTok and may no longer work.
  In the frontend the player shows its own cover.

#### Custom thumbnail

In the "TikTok" tab of the metadata an image can be added as "Custom
thumbnail". It is stored in its own field `tiktok_custom_thumbnail`, so the
read-only field `tiktok_thumbnail` of older records and the metadata update are
not affected. It is only used as preview image in the backend and takes
precedence over `tiktok_thumbnail`. Adding, replacing or removing it renews the
preview image automatically.

#### SQL changes

In order not to have to access the oEmbed interface permanently, fields are
added to the sys_file_metadata table. After updating, run
`vendor/bin/typo3 extension:setup -e tiktok` (or the database compare) once for
the new field `tiktok_custom_thumbnail`.

## 3 Developer Corner

### 3.1 ModifyTiktokOutputEvent

If you want to modify the output of the Tiktok HTML, you can use
the `ModifyTiktokOutputEvent`.

##### EventListener registration

In your extension, extend `Configuration/Services.yaml` once:

```yaml
Vendor\ExtName\EventListener\TiktokOutputEventListener:
    tags:
        -   name: event.listener
            identifier: 'tiktok/output'
            event: Ayacoo\Tiktok\Event\ModifyTiktokOutputEvent
```

```php
<?php

namespace Vendor\ExtName\EventListener;

use Ayacoo\Tiktok\Event\ModifyTiktokOutputEvent;

class TiktokOutputEventListener
{
    public function __invoke(ModifyTiktokOutputEvent $event): void
    {
        $output = $event->getOutput();
        $output = str_replace('src', 'data-src', $output);
        $event->setOutput($output);
    }
}
```

### 3.2 Backend Preview

In the backend, the preview image is the custom thumbnail, otherwise the
`tiktok_thumbnail`, otherwise a placeholder. The preview is used by
TextMediaRenderer. For online media, this
only displays the provider's icon, in this case tiktok. If you want to display
the thumbnail, for example, you need your own renderer that overwrites
Textmedia. An example renderer is available in the project. Caution: This
overwrites all text media elements, so only use this renderer as a basis.

You register a renderer in the TCA `Configuration/TCA/Overrides/tt_content.php`
with `$GLOBALS['TCA']['tt_content']['types']['textmedia']['previewRenderer'] = \Ayacoo\Tiktok\Rendering\TiktokPreviewRenderer::class;`

Documentation: https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/ContentElements/CustomBackendPreview.html

### 3.3 Content security policy

By default, CSP settings are added for the frontend and backend. These settings can be modified via YAML or events.

Take a look at the current documentation:
https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/ContentSecurityPolicy/Index.html

## 4 Administration corner

### 4.1 Versions and support

| Tiktok | TYPO3       | PHP       | Support / Development                |
|--------|-------------|-----------|--------------------------------------|
| 4.x    | 14.x        | 8.2 - 8.6 | features, bugfixes, security updates |
| 3.x    | 13.x        | 8.2 - 8.5 | bugfixes, security updates           |
| 2.x    | 12.x        | 8.1 - 8.4 | bugfixes, security updates           |
| 1.x    | 10.x - 11.x | 7.4 - 8.0 | security updates                     |

### 4.2 Release Management

tiktok uses [**semantic versioning**][2], which means, that

* **bugfix updates** (e.g. 1.0.0 => 1.0.1) just includes small bugfixes or
  security relevant stuff without breaking changes,
* **minor updates** (e.g. 1.0.0 => 1.1.0) includes new features and smaller
  tasks without breaking changes,
* and **major updates** (e.g. 1.0.0 => 2.0.0) breaking changes which can be
  refactorings, features or bugfixes.

### 4.3 Contribution

**Pull Requests** are gladly welcome! Nevertheless please don't forget to add an
issue and connect it to your pull requests. This
is very helpful to understand what kind of issue the **PR** is going to solve.

**Bugfixes**: Please describe what kind of bug your fix solve and give us
feedback how to reproduce the issue. We're going
to accept only bugfixes if we can reproduce the issue.

## 5 Thanks / Notices

- Special thanks to Georg Ringer and his [news][3] extension. A good template to
  build a TYPO3 extension. Here, for example, the structure of README.md is
  used.
- Thanks also to b13 for the [online-media-updater][5] extension. Parts of it
  were allowed to be included in this extension.

[1]: https://getcomposer.org/

[2]: https://semver.org/

[3]: https://github.com/georgringer/news

[4]: https://developers.tiktok.com/doc/embed-player

[5]: https://github.com/b13/online-media-updater

## 6 Support

If you are happy with the extension and would like to support it in any way, I
would appreciate the support of social institutions.
