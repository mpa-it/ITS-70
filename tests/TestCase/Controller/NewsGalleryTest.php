<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Agenda\Service\AgendaSeeder;
use App\Service\Publikasi;
use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;
use Laminas\Diactoros\UploadedFile;

/** Fase E: Berita & Galeri — tersembunyi saat kosong, alur terbit, peran Medkom, unggah foto aman. */
class NewsGalleryTest extends AppTestCase
{
    private string $pub;

    protected function setUp(): void
    {
        parent::setUp();
        (new AgendaSeeder())->run();
        Publikasi::reset();
        $this->pub = TMP . 'pub-uji-' . bin2hex(random_bytes(4));
        mkdir($this->pub);
        Configure::write('App.publicDir', $this->pub);
    }

    protected function tearDown(): void
    {
        Configure::delete('App.publicDir');
        $rm = function (string $d) use (&$rm): void {
            foreach (array_diff(scandir($d) ?: [], ['.', '..']) as $f) {
                is_dir("$d/$f") ? $rm("$d/$f") : unlink("$d/$f");
            }
            rmdir($d);
        };
        if (is_dir($this->pub)) {
            $rm($this->pub);
        }
        foreach (array_merge(glob(TMP . 'uji-*.jpg') ?: [], [TMP . 'palsu.jpg']) as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        Publikasi::reset();
        parent::tearDown();
    }

    private function jpeg(int $w = 800, int $h = 600): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, (int)imagecolorallocate($im, 1, 56, 128));
        $path = TMP . 'uji-' . bin2hex(random_bytes(4)) . '.jpg';
        imagejpeg($im, $path, 90);

        return $path;
    }

    private function upload(string $path, string $name = 'foto.jpg', string $type = 'image/jpeg'): UploadedFile
    {
        return new UploadedFile($path, (int)filesize($path), UPLOAD_ERR_OK, $name, $type);
    }

    public function testEmptyModulesAreHiddenEverywhere(): void
    {
        $this->get('/berita');
        $this->assertResponseCode(404);
        $this->get('/galeri');
        $this->assertResponseCode(404);
        $this->get('/');
        $this->assertResponseNotContains('href="/berita"');
        $this->assertResponseNotContains('href="/galeri"');
        $this->get('/sitemap.xml');
        $this->assertResponseNotContains('/berita');
    }

    public function testPublishFlowDraftScheduledAndPublic(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/berita/baru', ['title' => 'Draf Rahasia', 'body' => 'Isi.', 'status' => 'draft']);
        $this->post('/admin/berita/baru', ['title' => 'Terjadwal Nanti', 'body' => 'Isi.', 'status' => 'published', 'published_at' => '2030-01-01T08:00']);
        $this->post('/admin/berita/baru', ['title' => 'Kabar Terbit', 'body' => "Paragraf satu.\n\nParagraf <b>dua</b>.", 'status' => 'published', 'agenda_slug' => 'golf']);
        $this->post('/admin/berita/baru', ['title' => 'Tanpa Isi', 'status' => 'published']);
        $this->assertResponseContains('Isi berita wajib diisi sebelum terbit');
        Publikasi::reset();
        $this->get('/berita');
        $this->assertResponseOk();
        $this->assertResponseContains('Kabar Terbit');
        $this->assertResponseNotContains('Draf Rahasia');
        $this->assertResponseNotContains('Terjadwal Nanti');
        $this->get('/berita/kabar-terbit');
        $this->assertResponseOk();
        $this->assertResponseContains('Paragraf &lt;b&gt;dua&lt;/b&gt;.', 'isi di-escape');
        $this->assertResponseContains('href="/agenda/golf"');
        $this->get('/berita/draf-rahasia');
        $this->assertResponseCode(404);
        $this->get('/agenda/golf');
        $this->assertResponseContains('Kabar Terbit');
        $this->get('/');
        $this->assertResponseContains('href="/berita"');
        $this->post('/admin/berita/baru', ['title' => 'Kabar Terbit', 'body' => 'Lagi.', 'status' => 'published']);
        $this->assertSame(1, $this->getTableLocator()->get('NewsPosts')->find()->where(['slug' => 'kabar-terbit-2'])->count(), 'slug unik');
    }

    public function testMedkomCanWriteButNotPublishOrHide(): void
    {
        $this->loginAs($this->makeUser('medkom'));
        $this->post('/admin/berita/baru', ['title' => 'Usulan Medkom', 'body' => 'Isi.', 'status' => 'published']);
        $row = $this->getTableLocator()->get('NewsPosts')->find()->where(['title' => 'Usulan Medkom'])->firstOrFail();
        $this->assertSame('review', $row->get('status'), 'Medkom diarahkan ke Siap ditinjau');
        $this->post('/admin/berita/' . $row->get('id') . '/hapus');
        $this->assertResponseCode(403);
        $this->get('/admin/galeri');
        $this->assertResponseOk();
    }

    public function testGalleryUploadValidatesAndPublishNeedsPhotos(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/galeri/baru', ['title' => 'Album Uji', 'event_date' => '2026-12-13']);
        $album = $this->getTableLocator()->get('GalleryAlbums')->find()->where(['title' => 'Album Uji'])->firstOrFail();
        $id = (int)$album->get('id');
        $this->post('/admin/galeri/' . $id, ['title' => 'Album Uji', 'published' => '1', 'version' => 1]);
        $this->assertSame(false, (bool)$this->getTableLocator()->get('GalleryAlbums')->get($id)->get('published'), 'tidak tayang tanpa foto');
        $fake = TMP . 'palsu.jpg';
        file_put_contents($fake, '<?php echo 1;');
        $this->configRequest(['files' => ['foto' => [$this->upload($this->jpeg()), $this->upload($fake, 'palsu.jpg')]]]);
        $this->post('/admin/galeri/' . $id . '/unggah');
        $this->assertSame(1, $this->getTableLocator()->get('GalleryPhotos')->find()->where(['album_id' => $id])->count(), 'berkas palsu ditolak');
        $photo = $this->getTableLocator()->get('GalleryPhotos')->find()->where(['album_id' => $id])->firstOrFail();
        $this->assertFileExists($this->pub . '/uploads/galeri/' . $id . '/' . $photo->get('file'));
        $this->assertFileExists($this->pub . '/uploads/galeri/' . $id . '/' . $photo->get('thumb_file'));
        $this->assertFileExists($this->pub . '/uploads/.htaccess');
        $this->replaceRequest([]); // berkas unggahan tidak terbawa ke permintaan berikutnya
        $version = (int)$this->getTableLocator()->get('GalleryAlbums')->get($id)->get('version');
        $this->post('/admin/galeri/' . $id, ['title' => 'Album Uji', 'published' => '1', 'version' => $version]);
        Publikasi::reset();
        $this->get('/galeri');
        $this->assertResponseOk();
        $this->assertResponseContains('Album Uji');
        $this->get('/galeri/album-uji');
        $this->assertResponseOk();
        $this->assertResponseContains('data-lightbox');
    }
}
