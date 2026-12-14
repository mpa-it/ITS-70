<?php
declare(strict_types=1);

namespace App\Controller;

class LegalController extends AppController
{
    public function privacy(): void
    {
        $this->viewBuilder()->setLayout('public');
    }
}
