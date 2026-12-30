<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Test\Unit;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Uploader;
use PHPUnit\Framework\TestCase;
use RequestDesk\CaseStudy\Model\ImageUploadCheck;

class ImageUploadCheckTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'casestudy');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public static function pictures(): array
    {
        return ['jpg' => ['imagejpeg'], 'png' => ['imagepng'], 'gif' => ['imagegif'], 'webp' => ['imagewebp']];
    }

    /** @dataProvider pictures */
    public function testPicturesPass(string $write): void
    {
        $write(imagecreatetruecolor(4, 3), $this->path);
        (new ImageUploadCheck())->validate($this->path);
        $this->addToAssertionCount(1);
    }

    public static function otherFiles(): array
    {
        return [
            'empty' => [''],
            'php' => ['<?php echo 1;'],
            'html' => ['<html><script>alert(1)</script></html>'],
            'svg' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'bitmap' => ["BM" . pack('VvvVVVVvv', 58, 0, 0, 54, 40, 1, 1, 1, 24) . str_repeat("\0", 28)],
        ];
    }

    /** @dataProvider otherFiles */
    public function testOtherFilesAreRefused(string $contents): void
    {
        file_put_contents($this->path, $contents);
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('not a picture');
        (new ImageUploadCheck())->validate($this->path);
    }

    public function testSizeLimit(): void
    {
        imagepng(imagecreatetruecolor(4, 3), $this->path);
        $file = fopen($this->path, 'r+');
        ftruncate($file, ImageUploadCheck::MAX_BYTES);
        (new ImageUploadCheck())->validate($this->path);
        ftruncate($file, ImageUploadCheck::MAX_BYTES + 1);
        fclose($file);
        clearstatcache();
        $this->expectExceptionMessage('larger than 5 MB');
        (new ImageUploadCheck())->validate($this->path);
    }

    public function testRunsInsideTheUploader(): void
    {
        $uploader = $this->createMock(Uploader::class);
        $check = new ImageUploadCheck();
        $uploader->expects(self::once())->method('addValidateCallback')
            ->with('casestudy_image', $check, 'validate');
        $check->attach($uploader);
    }
}
