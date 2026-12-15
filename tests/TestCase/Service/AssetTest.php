<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Asset;
use App\Test\TestCase\AppTestCase;

class AssetTest extends AppTestCase
{
    public function testExistingAssetGetsContentFingerprint(): void
    {
        $url = Asset::url('/css/main.css');
        $this->assertMatchesRegularExpression('#^/css/main\.css\?v=[0-9a-f]{10}$#', $url);
        $this->assertSame(substr((string)md5_file(WWW_ROOT . 'css/main.css'), 0, 10), substr($url, -10));
    }

    public function testMissingAssetAndTraversalStayPlain(): void
    {
        $this->assertSame('/css/tidak-ada.css', Asset::url('/css/tidak-ada.css'));
        $this->assertSame('/../config/app.php', Asset::url('/../config/app.php'));
    }

    public function testLayoutsReferenceFingerprintedAssets(): void
    {
        $this->get('/');
        $this->assertResponseOk();
        $this->assertMatchesRegularExpression('#href="/css/main\.css\?v=[0-9a-f]{10}"#', (string)$this->_response->getBody());
        $this->assertMatchesRegularExpression('#/img/icons\.svg\?v=[0-9a-f]{10}\#i-#', (string)$this->_response->getBody());
    }
}
