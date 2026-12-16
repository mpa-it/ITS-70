<?php
declare(strict_types=1);

namespace App\Test\TestCase\Sponsorship;

use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use RuntimeException;
use Sponsorship\Service\LogoProcessor;

/** Logo sponsor: digambar ulang ke PNG berukuran terbatas; format/ukuran/dimensi berbahaya ditolak. */
class LogoProcessorTest extends TestCase
{
    private string $pub;

    /**
     * @var list<string>
     */
    private array $tmp = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!function_exists('imagecreatefromstring')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }
        $this->pub = TMP . 'pub-logo-' . bin2hex(random_bytes(4));
        mkdir($this->pub, 0755, true);
        Configure::write('App.publicDir', $this->pub);
    }

    protected function tearDown(): void
    {
        Configure::delete('App.publicDir');
        foreach ($this->tmp as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        $rm = function (string $d) use (&$rm): void {
            foreach (array_diff(scandir($d) ?: [], ['.', '..']) as $f) {
                is_dir("$d/$f") ? $rm("$d/$f") : unlink("$d/$f");
            }
            rmdir($d);
        };
        if (is_dir($this->pub)) {
            $rm($this->pub);
        }
        parent::tearDown();
    }

    private function file(string $bytes): string
    {
        $p = (string)tempnam(TMP, 'logo');
        file_put_contents($p, $bytes);
        $this->tmp[] = $p;

        return $p;
    }

    private function png(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, (int)imagecolorallocate($im, 10, 40, 90));
        ob_start();
        imagepng($im);

        return (string)ob_get_clean();
    }

    public function testLargeLogoIsRedrawnAsBoundedPngInProtectedFolder(): void
    {
        $bytes = $this->png(1600, 400);
        $name = LogoProcessor::store($this->file($bytes), strlen($bytes));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $name);
        $out = LogoProcessor::dir() . DIRECTORY_SEPARATOR . $name;
        $info = getimagesize($out);
        $this->assertNotFalse($info);
        $this->assertSame([800, 200, IMAGETYPE_PNG], [$info[0], $info[1], $info[2]]);
        $this->assertStringContainsString('Require all denied', (string)file_get_contents($this->pub . '/uploads/.htaccess'));
    }

    public function testRejectsOversizeSvgTinyAndBrokenFiles(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $tiny = $this->png(30, 10);
        $cases = [
            'Ukuran logo maksimal 2 MB.' => [$this->file('x'), LogoProcessor::MAX_BYTES + 1],
            'Format logo harus PNG, JPG, atau WebP.' => [$this->file($svg), strlen($svg)],
            'Dimensi logo tidak wajar (minimal 40x20 piksel).' => [$this->file($tiny), strlen($tiny)],
        ];
        foreach ($cases as $msg => [$path, $size]) {
            try {
                LogoProcessor::store($path, $size);
                $this->fail('Harus ditolak: ' . $msg);
            } catch (RuntimeException $e) {
                $this->assertSame($msg, $e->getMessage());
            }
        }
        $this->assertFalse(is_dir($this->pub . '/uploads/sponsor'), 'berkas yang ditolak tidak menyentuh folder publik');
    }
}
