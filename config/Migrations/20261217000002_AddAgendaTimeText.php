<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Waktu acara berupa teks bebas (mis. "08.00-12.00 WIB"); kosong = "Diumumkan panitia". Idempoten, tidak menghapus data. */
class AddAgendaTimeText extends BaseMigration
{
    public function up(): void
    {
        $t = $this->table('agendas');
        if (!$t->hasColumn('time_text')) {
            $t->addColumn('time_text', 'string', ['limit' => 80, 'null' => true, 'default' => null, 'after' => 'venue'])->update();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tidak menghapus data.
    }
}
