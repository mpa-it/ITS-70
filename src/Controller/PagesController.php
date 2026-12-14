<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Exception\NotFoundException;

class PagesController extends AppController
{
    public function display(string ...$path): void
    {
        if ($path !== ['home']) {
            throw new NotFoundException();
        }
        $this->set('title', 'Goes to 70th Teknik Sipil ITS');
        $this->render('home');
    }
}
