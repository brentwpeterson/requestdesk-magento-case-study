<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Uploader;

/**
 * Checks an uploaded picture by its contents, before it is moved into the public media folder.
 */
class ImageUploadCheck
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    /**
     * Add this check to an uploader. It runs inside save(), after the extension check.
     */
    public function attach(Uploader $uploader): void
    {
        $uploader->addValidateCallback('casestudy_image', $this, 'validate');
    }

    /**
     * @throws LocalizedException
     */
    public function validate(string $path): void
    {
        $bytes = is_file($path) ? (int) filesize($path) : 0;
        if ($bytes > self::MAX_BYTES) {
            throw new LocalizedException(__('The image is larger than 5 MB. Upload a smaller one.'));
        }
        // getimagesize() reads the file itself, so a renamed file does not pass. Empty files raise a notice.
        $info = $bytes ? @getimagesize($path) : false; // phpcs:ignore Generic.PHP.NoSilencedErrors
        if (!$info || !in_array($info[2], self::TYPES, true) || $info[0] < 1 || $info[1] < 1) {
            throw new LocalizedException(__('This file is not a picture we can use. Upload a JPG, PNG, GIF or WebP.'));
        }
    }
}
