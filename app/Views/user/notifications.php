<?php
// app/Views/user/notifications.php
// Layout : app/Views/layouts/user_layout.php
// Variable : $notifs (voir App\Libraries\NotificationKpi::liste)

$fmt  = static fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
$date = static fn (string $d) => date('d/m/Y', strtotime($d));
?>
<?= $this->extend('layouts/user_layout') ?>

<?= $this->section('content') ?>

<div class="mb-4">
    <h1 class="text-2xl font-bold text-slate-800">Notifications</h1>
    <p class="text-sm text-slate-500">KPI dont la valeur n'atteint pas l'objectif. Une notification disparaît dès qu'un plan d'action est créé.</p>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-semibold text-slate-700">À traiter</h2>
        <span class="text-xs font-semibold px-3 py-1 rounded-full <?= $notifs ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
            <?= count($notifs) ?> notification<?= count($notifs) > 1 ? 's' : '' ?>
        </span>
    </div>

    <?php if (empty($notifs)): ?>
        <div class="py-16 px-6 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <p class="font-semibold text-slate-700">Aucune notification</p>
            <p class="text-sm text-slate-500">Tous vos KPI respectent leur objectif, ou un plan d'action existe déjà.</p>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($notifs as $n):
                $lien = site_url('utilisateur/plan-action') . '?' . http_build_query([
                    'kpi'  => $n['id_configuration'],
                    'date' => $n['date'],
                ]);
                $u = ! empty($n['unite']) ? ' ' . $n['unite'] : '';
            ?>
                <li class="flex flex-wrap sm:flex-nowrap items-start gap-4 p-4 sm:p-5 hover:bg-slate-50">
                    <span class="shrink-0 w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    </span>

                    <div class="flex-1 min-w-0">
                        <p class="text-slate-800">
                            Le KPI <strong><?= esc($n['nom']) ?></strong>
                            du <strong><?= $date($n['date']) ?></strong>
                            est <strong><?= esc($n['comparaison']) ?></strong>
                            à l'objectif <strong><?= esc($fmt($n['objectif'])) ?><?= esc($u) ?></strong>.
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            <?= esc($n['departement']) ?> · <?= esc($n['periode']) ?> ·
                            valeur saisie : <span class="font-semibold text-rose-600"><?= esc($fmt($n['valeur'])) ?><?= esc($u) ?></span>
                        </p>
                    </div>

                    <a href="<?= esc($lien, 'attr') ?>"
                       class="shrink-0 inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg px-4 py-2.5 transition">
                        Résoudre ce problème
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>