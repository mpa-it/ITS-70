<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Sponsorship\Model\Entity\SponsorPackage> $packages
 * @var list<\Sponsorship\Model\Entity\SponsorBenefitRow> $rows
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var string $idem
 * @var string $timeToken
 * @var array<string, mixed> $errors
 * @var array<string, mixed> $old
 */
use App\Site;

$this->assign('title', 'Sponsorship 70th · ' . Site::NAME);
$this->assign('description', 'Paket sponsorship rangkaian Goes to 70th Teknik Sipil ITS: tujuh paket (Rp 5 jt–Rp 300 jt), tabel benefit lengkap, dan formulir minat.');
$this->assign('nav', 'sponsorship');
$this->assign('bodyClass', 'head-dark');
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
<section class="sphead">
  <div class="sphead__aurora" aria-hidden="true"></div>
  <div class="wrap sphead__grid">
    <div>
      <nav class="crumbs crumbs--light" aria-label="Jejak halaman"><a href="/">Beranda</a> / Sponsorship</nav>
      <p class="eyebrow eyebrow--light">Sponsorship 70th</p>
      <h1 class="display sphead__title">Tumbuh bersama <em>70 tahun</em> Teknik Sipil ITS</h1>
      <p class="sphead__lead">Bergabunglah sebagai sponsor rangkaian <strong><?= h(Site::NAME) ?></strong> bertema <em><?= h(Site::TAGLINE) ?></em>. Satu sponsorship, banyak momen bersama keluarga besar Teknik Sipil ITS.</p>
      <p class="btn-row"><a class="btn btn--light" href="#minat">Ajukan minat sponsorship</a><a class="btn btn--ghost" href="#paket">Lihat paket &amp; benefit</a></p>
    </div>
    <dl class="spfacts">
      <div><dt>Agenda</dt><dd><b class="num-accent"><?= count($agendas) ?></b><span>yang akan datang, hingga November 2027</span></dd></div>
      <div><dt>Paket</dt><dd><b class="num-accent"><?= count($packages) ?></b><span>Mulai Rp 5 jt · nilai dapat dinegosiasikan</span></dd></div>
      <div><dt>Sejak</dt><dd><b class="num-accent">1957</b><span>Alumni lintas generasi Teknik Sipil ITS</span></dd></div>
    </dl>
  </div>
</section>

<section class="section section--tight" aria-labelledby="judul-mengapa">
  <div class="wrap">
    <div class="shead shead--center"><div><p class="eyebrow" data-reveal>Mengapa menjadi sponsor</p><h2 class="display h-xl" id="judul-mengapa" data-split>Satu sponsorship, <em>banyak</em> momen</h2></div></div>
    <ul class="reasons" data-stagger>
      <li data-reveal><span class="reasons__ico"><?= $this->Icon->i('calendar') ?></span><h3><?= count($agendas) ?> agenda menuju puncak · hingga November 2027</h3><p>Dari Civil Bukber (20 Februari 2027) hingga Puncak Civil Reunion di Graha ITS (20 November 2027): eksposur berkelanjutan, bukan satu hari.</p></li>
      <li data-reveal><span class="reasons__ico"><?= $this->Icon->i('users') ?></span><h3>Jaringan alumni lintas generasi</h3><p>Alumni Teknik Sipil ITS sejak 1957 berkiprah sebagai pengambil keputusan di BUMN, kontraktor, konsultan, pemerintah, dan akademisi.</p></li>
      <li data-reveal><span class="reasons__ico"><?= $this->Icon->i('sparkle') ?></span><h3>Eksposur terukur</h3><p>Logo Anda tampil di portal digital Teknik Sipil ITS 70th dengan laporan tayangan &amp; klik bulanan sebagai bukti untuk manajemen Anda.</p></li>
      <li data-reveal><span class="reasons__ico"><?= $this->Icon->i('building') ?></span><h3>Kontribusi nyata</h3><p>Mendukung pengembangan Departemen Teknik Sipil ITS menuju Roadmap 100 Tahun dan kegiatan sosial Civil Care.</p></li>
    </ul>
    <ul class="agchips" aria-label="Agenda yang dapat disponsori">
<?php foreach ($agendas as $a) : ?>
      <li><a href="/agenda/<?= h($a->slug) ?>"><?= $this->Icon->agenda($a->slug) ?><?= h(explode(' · ', $a->title)[0]) ?></a></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section section--ivory" id="paket" aria-labelledby="judul-paket">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Paket</p><h2 class="display h-xl" id="judul-paket" data-split>Paket sponsorship</h2></div><p class="lead" data-reveal>Tujuh tingkatan kemitraan. Nilai dapat dinegosiasikan.</p></div>
    <ol class="tiers" aria-label="Tingkatan paket, dari tertinggi">
<?php foreach ($packages as $i => $p) : ?>
      <li class="tiers__item tiers__item--<?= (int)$i ?>"><span class="tiers__name"><?= h($p->name) ?></span><span class="tiers__price num-accent"><?= h($p->priceLabel()) ?></span></li>
<?php endforeach; ?>
    </ol>
    <div class="table-wrap" role="region" aria-label="Tabel benefit paket sponsorship (geser ke samping pada layar kecil)" tabindex="0">
      <table class="pkg">
        <caption class="visually-hidden">Benefit setiap paket sponsorship</caption>
        <thead><tr><th scope="col">Benefit</th>
<?php foreach ($packages as $p) : ?>
          <th scope="col"><?= h($p->name) ?><small><?= h($p->priceLabel()) ?></small></th>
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
    <?php foreach ($packages as $p) :
        $c = $cells[$p->slug] ?? '–'; ?>
            <?php if ($c === '✓') : ?>
            <td class="pkg__yes"><?= $this->Icon->i('check') ?><span class="visually-hidden">Ya</span></td>
            <?php elseif ($c === '–') : ?>
            <td class="pkg__no"><span aria-hidden="true">–</span><span class="visually-hidden">Tidak</span></td>
            <?php else : ?>
            <td><?= h($c) ?></td>
            <?php endif; ?>
    <?php endforeach; ?>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="table-hint"><?= $this->Icon->i('arrow-right') ?>Geser tabel ke samping untuk melihat seluruh paket.</p>
    <p class="note note--box"><?= $this->Icon->i('info') ?><span><strong>Komitmen data pribadi:</strong> panitia tidak membagikan data pribadi peserta/alumni kepada sponsor (UU No. 27/2022). Laporan kepada sponsor hanya berupa statistik agregat.</span></p>
  </div>
</section>

<?= $this->cell('Sponsorship.Showcase', ['sponsorship']) ?>

<section class="section" id="minat" aria-labelledby="judul-minat">
  <div class="wrap apply">
    <div class="apply__intro">
      <p class="eyebrow" data-reveal>Ajukan minat</p>
      <h2 class="display h-xl" id="judul-minat" data-split>Mari berdiskusi</h2>
      <p class="lead" data-reveal>Isi formulir singkat ini untuk mendapatkan proposal sponsorship lengkap (PDF). Narahubung panitia akan menghubungi Anda dalam 1–2 hari kerja untuk menyusun kerja sama yang paling sesuai.</p>
      <ol class="flow">
        <li><b>Kirim formulir</b><span>Pilih paket bila sudah ada gambaran; boleh juga belum menentukan.</span></li>
        <li><b>Terima proposal</b><span>Bila dicentang, tautan proposal (PDF) pribadi dikirim ke e-mail Anda, berlaku 30 hari.</span></li>
        <li><b>Diskusi kerja sama</b><span>Narahubung menghubungi Anda dalam 1–2 hari kerja.</span></li>
      </ol>
      <ul class="contacts">
        <li><?= $this->Icon->i('mail') ?><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
        <li><?= $this->Icon->i('chat') ?><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>" rel="noopener">WhatsApp <?= h(Site::WA_NAME) ?> · <?= h(Site::WA_DISPLAY) ?></a><small>Jam kerja, <?= h(Site::WA_HOURS) ?></small></li>
      </ul>
    </div>
    <?= $this->Form->create(null, ['url' => '/sponsorship', 'class' => 'form form--grid', 'novalidate' => true]) ?>
      <?= $this->Flash->render() ?>
      <input type="hidden" name="idem" value="<?= h($idem) ?>">
      <input type="hidden" name="_t" value="<?= h($timeToken) ?>">
      <div class="hp" aria-hidden="true"><label for="website">Jangan diisi</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="form__row"><label for="f-company">Perusahaan / instansi <span class="req" aria-hidden="true">*</span></label><input id="f-company" name="company" type="text" maxlength="160" required autocomplete="organization" value="<?= h($val('company')) ?>"<?= isset($errors['company']) ? ' aria-invalid="true" aria-describedby="err-company"' : '' ?>><?= $err('company') ?></div>
      <div class="form__row"><label for="f-name">Nama narahubung <span class="req" aria-hidden="true">*</span></label><input id="f-name" name="name" type="text" maxlength="120" required autocomplete="name" value="<?= h($val('name')) ?>"<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="err-name"' : '' ?>><?= $err('name') ?></div>
      <div class="form__row"><label for="f-job">Jabatan <small>(opsional)</small></label><input id="f-job" name="job_title" type="text" maxlength="120" autocomplete="organization-title" value="<?= h($val('job_title')) ?>"<?= isset($errors['job_title']) ? ' aria-invalid="true" aria-describedby="err-job_title"' : '' ?>><?= $err('job_title') ?></div>
      <div class="form__row"><label for="f-email">E-mail <span class="req" aria-hidden="true">*</span></label><input id="f-email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= h($val('email')) ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="err-email"' : '' ?>><?= $err('email') ?></div>
      <div class="form__row"><label for="f-phone">WhatsApp / telepon <small>(opsional)</small></label><input id="f-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= h($val('phone')) ?>"<?= isset($errors['phone']) ? ' aria-invalid="true" aria-describedby="err-phone"' : '' ?>><?= $err('phone') ?></div>
      <div class="form__row"><label for="f-pkg">Paket yang diminati <small>(opsional)</small></label>
        <select id="f-pkg" name="package_pref"><option value="">Belum menentukan</option>
<?php foreach ($packages as $p) : ?>
          <option value="<?= h($p->slug) ?>"<?= $val('package_pref') === $p->slug ? ' selected' : '' ?>><?= h($p->name) ?> · <?= h($p->priceLabel()) ?></option>
<?php endforeach; ?>
        </select><?= $err('package_pref') ?></div>
      <div class="form__row form__row--full"><label for="f-msg">Pesan <small>(opsional)</small></label><textarea id="f-msg" name="message" rows="4" maxlength="3000"><?= h($val('message')) ?></textarea></div>
      <div class="form__check"><input id="f-prop" type="checkbox" name="want_proposal" value="1"<?= $val('want_proposal') === '1' ? ' checked' : '' ?>><label for="f-prop">Saya ingin menerima proposal sponsorship (PDF).</label></div>
      <div class="form__check"><input id="f-consent" type="checkbox" name="consent" value="1" required<?= isset($errors['consent']) ? ' aria-invalid="true" aria-describedby="err-consent"' : '' ?>><label for="f-consent">Saya menyetujui data saya diproses panitia untuk menindaklanjuti minat ini sesuai <a href="/privasi">Kebijakan Privasi</a>.</label></div>
      <?= $err('consent') ?><?= $err('idem') ?>
      <p class="form__foot"><button class="btn btn--primary" type="submit">Kirim minat sponsorship</button><span>Data Anda hanya digunakan panitia untuk menindaklanjuti sponsorship.</span></p>
    <?= $this->Form->end() ?>
  </div>
</section>
</main>
