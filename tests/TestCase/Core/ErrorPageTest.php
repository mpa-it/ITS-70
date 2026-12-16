<?php
declare(strict_types=1);

namespace App\Test\TestCase\Core;

use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;

class ErrorPageTest extends AppTestCase
{
    public function testNotFoundUsesBrandedStandaloneLayout(): void
    {
        $debug = Configure::read('debug');
        Configure::write('debug', false);
        $this->get('/halaman-yang-tidak-ada');
        $this->assertResponseCode(404);
        $this->assertResponseContains('Halaman tidak ditemukan');
        $this->assertResponseContains('href="/agenda"');
        $this->assertResponseContains('/css/main.css?v=');
        $this->assertResponseContains('noindex');
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', (string)$this->_response->getBody());
        Configure::write('debug', $debug);
    }
}
