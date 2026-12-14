<?php
/**
 * @var \Cake\View\View $this
 * @var list<\Sponsorship\Model\Entity\SponsorPackage> $packages
 * @var list<\Sponsorship\Model\Entity\SponsorBenefitRow> $rows
 * @var string $idem
 * @var string $timeToken
 * @var array<string, mixed> $errors
 * @var array<string, mixed> $old
 */
use App\Site;

$this->assign('title', 'Sponsorship 70th · ' . Site::NAME);
$this->assign('description', 'Paket sponsorship rangkaian Goes to 70th Teknik Sipil ITS: tujuh paket, tabel benefit, dan formulir minat.');
$this->assign('nav', 'sponsorship');
$val = static fn(string $k): string => (string)($old[$k] ?? '');
$err = static function (string $k) use ($errors): string {
    $e = $errors[$k] ?? null;
    if (!is_array($e) || $e === []) {
        return '';
    }

    return '<p class="form__err" id="err-' . h($k) . '">' . h((string)reset($e)) . '</p>';
};
?>
<main id="isi">
<section class="phero">
  <div class="phero__aurora" aria-hidden="true"></div>
  <p class="phero__big" aria-hidden="true" data-parallax="0.12">70</p>
  <div class="wrap phero__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Sponsorship</nav>
      <h1 class="display" data-split>Tumbuh bersama 70 tahun Teknik Sipil ITS</h1>
      <p class="eyebrow phero__sub">Rangkaian <?= h(Site::NAME) ?> · <?= h(Site::TAGLINE) ?></p>
      <p class="btn-row" data-reveal><a class="btn btn--primary" href="#minat">Ajukan minat sponsorship</a></p>
    </div>
    <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/ring.webp" alt="" width="1600" height="900" decoding="async" data-parallax="0.06"></div></div>
  </div>
</section>

<section class="section section--tight">
  <div class="wrap">
    <div class="shead">
      <div><p class="eyebrow" data-reveal>Mengapa sponsor</p><h2 class="display h-xl" data-split>Satu sponsorship, delapan momen bersama keluarga besar Teknik Sipil ITS</h2></div>
    </div>
    <ul class="why" data-stagger>
      <li data-reveal><h3>8 agenda · Februari–November 2027</h3><p>Dari Civil Bukber (20 Februari 2027) hingga Puncak Civil Reunion di Graha ITS (20 November 2027): eksposur berkelanjutan, bukan satu hari.</p></li>
      <li data-reveal><h3>Jaringan alumni lintas generasi</h3><p>Alumni Teknik Sipil ITS sejak 1957 berkiprah sebagai pengambil keputusan di BUMN, kontraktor, konsultan, pemerintah, dan akademisi.</p></li>
      <li data-reveal><h3>Eksposur terukur</h3><p>Logo Anda tampil di portal digital Teknik Sipil ITS 70th. Laporan tayangan &amp; klik bulanan dapat disepakati bersama panitia.</p></li>
      <li data-reveal><h3>Kontribusi nyata</h3><p>Mendukung pengembangan Departemen Teknik Sipil ITS menuju Roadmap 100 Tahun dan kegiatan sosial Civil Care.</p></li>
    </ul>
  </div>
</section>

<section class="section section--ivory" aria-labelledby="judul-paket">
  <div class="wrap">
    <div class="shead">
      <div><p class="eyebrow" data-reveal>Paket</p><h2 class="display h-xl" id="judul-paket" data-split>Paket sponsorship</h2></div><p class="lead" data-reveal>Nilai dapat dinegosiasikan.</p></div>
    <div class="table-wrap" role="region" aria-label="Tabel benefit paket sponsorship" tabindex="0">
      <table class="pkg">
        <caption class="visually-hidden">Benefit setiap paket sponsorship</caption>
        <thead><tr><th scope="col">Benefit</th>
<?php foreach ($packages as $p) : ?>
          <th scope="col"><?= h($p->name) ?><br><small><?= h($p->priceLabel()) ?></small></th>
<?php endforeach; ?>
        </tr></thead>
        <tbody>
<?php $grp = null; foreach ($rows as $r) :
    if ($r->grp !== $grp) :
        $grp = $r->grp; ?>
          <tr class="pkg__grp"><th scope="colgroup" colspan="<?= count($packages) + 1 ?>"><?= h($grp) ?></th></tr>
    <?php endif;
    $cells = $r->cellMap(); ?>
          <tr><th scope="row"><?= h($r->label) ?></th>
    <?php foreach ($packages as $p) : ?>
            <td><?= h($cells[$p->slug] ?? '–') ?></td>
    <?php endforeach; ?>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="section" id="minat" aria-labelledby="judul-minat">
  <div class="wrap apply">
    <div class="apply__intro">
      <p class="eyebrow" data-reveal>Formulir minat</p>
      <h2 class="display h-xl" id="judul-minat" data-split>Ajukan minat sponsorship</h2>
      <p class="lead" data-reveal>Isi formulir berikut; panitia akan menghubungi Anda melalui e-mail atau WhatsApp. Anda juga dapat meminta proposal (PDF) yang kami kirim lewat tautan pribadi berumur 30 hari.</p>
    </div>
    <?= $this->Form->create(null, ['url' => '/sponsorship', 'class' => 'form', 'novalidate' => true]) ?>
      <?= $this->Flash->render() ?>
      <input type="hidden" name="idem" value="<?= h($idem) ?>">
      <input type="hidden" name="_t" value="<?= h($timeToken) ?>">
      <div class="hp" aria-hidden="true"><label for="website">Jangan diisi</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="form__row"><label for="f-name">Nama lengkap</label><input id="f-name" name="name" type="text" maxlength="120" required autocomplete="name" value="<?= h($val('name')) ?>"<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="err-name"' : '' ?>><?= $err('name') ?></div>
      <div class="form__row"><label for="f-company">Perusahaan / instansi</label><input id="f-company" name="company" type="text" maxlength="160" required autocomplete="organization" value="<?= h($val('company')) ?>"<?= isset($errors['company']) ? ' aria-invalid="true" aria-describedby="err-company"' : '' ?>><?= $err('company') ?></div>
      <div class="form__row"><label for="f-email">E-mail</label><input id="f-email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= h($val('email')) ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="err-email"' : '' ?>><?= $err('email') ?></div>
      <div class="form__row"><label for="f-phone">WhatsApp / telepon <small>(opsional)</small></label><input id="f-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= h($val('phone')) ?>"<?= isset($errors['phone']) ? ' aria-invalid="true" aria-describedby="err-phone"' : '' ?>><?= $err('phone') ?></div>
      <div class="form__row"><label for="f-pkg">Paket yang diminati <small>(opsional)</small></label>
        <select id="f-pkg" name="package_pref"><option value="">Belum menentukan</option>
<?php foreach ($packages as $p) : ?>
          <option value="<?= h($p->slug) ?>"<?= $val('package_pref') === $p->slug ? ' selected' : '' ?>><?= h($p->name) ?> · <?= h($p->priceLabel()) ?></option>
<?php endforeach; ?>
        </select><?= $err('package_pref') ?></div>
      <div class="form__row"><label for="f-msg">Pesan <small>(opsional)</small></label><textarea id="f-msg" name="message" rows="4" maxlength="3000"><?= h($val('message')) ?></textarea></div>
      <div class="form__check"><input id="f-prop" type="checkbox" name="want_proposal" value="1"<?= $val('want_proposal') === '1' ? ' checked' : '' ?>><label for="f-prop">Saya ingin menerima proposal sponsorship (PDF).</label></div>
      <div class="form__check"><input id="f-consent" type="checkbox" name="consent" value="1" required<?= isset($errors['consent']) ? ' aria-invalid="true" aria-describedby="err-consent"' : '' ?>><label for="f-consent">Saya menyetujui data saya diproses panitia untuk menindaklanjuti minat ini sesuai <a href="/privasi">Kebijakan Privasi</a>.</label></div>
      <?= $err('consent') ?><?= $err('idem') ?>
      <button class="btn btn--primary" type="submit">Kirim minat</button>
    <?= $this->Form->end() ?>
  </div>
</section>
</main>
