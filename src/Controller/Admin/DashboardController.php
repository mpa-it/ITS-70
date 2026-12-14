<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class DashboardController extends AppController
{
    public function index(): void
    {
        $this->set('user', $this->currentUser());
    }
}
