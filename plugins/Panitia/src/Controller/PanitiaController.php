<?php
declare(strict_types=1);

namespace Panitia\Controller;

use App\Controller\AppController;
use Panitia\Model\PanitiaTablesTrait;

class PanitiaController extends AppController
{
    use PanitiaTablesTrait;

    public function index(): void
    {
        $this->viewBuilder()->setLayout('public');
        $this->set(['roles' => $this->roles(), 'byRole' => $this->membersByRole(true)]);
    }
}
