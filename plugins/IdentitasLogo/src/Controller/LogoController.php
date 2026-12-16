<?php
declare(strict_types=1);

namespace IdentitasLogo\Controller;

use App\Controller\AppController;
use IdentitasLogo\LogoContent;

class LogoController extends AppController
{
    public function index(): void
    {
        $c = new LogoContent();
        $this->viewBuilder()->setLayout('public');
        $this->set(['meaning' => $c->meaning(), 'winner' => $c->winner(), 'rules' => $c->rulesConfirmed(), 'elements' => $c->elements()]);
    }
}
