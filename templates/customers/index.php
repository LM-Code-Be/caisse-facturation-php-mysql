<?php /** Fichier clients. @var \App\Domain\Customer\Customer[] $customers */ ?>
<div class="card">
    <div class="card-header">
        <form method="get" action="/customers" class="d-flex gap-2 flex-grow-1">
            <div class="input-group search-max">
                <span class="input-group-text"><?= icon('search') ?></span>
                <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nom, téléphone ou n° de TVA" aria-label="Rechercher un client">
            </div>
            <button class="btn btn-outline-secondary">Rechercher</button>
        </form>
        <a href="/customers/new" class="btn btn-primary btn-icon"><?= icon('person-plus') ?>Nouveau client</a>
    </div>
    <?php if ($customers === []): ?>
        <div class="empty-state"><?= icon('people') ?>Aucun client trouvé.<br><a href="/customers/new">Ajouter un client</a></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Client</th><th>Téléphone</th><th>E-mail</th><th>N° TVA</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-light"><?= initials($c->name) ?></span>
                                <div>
                                    <a class="row-link" href="/customers/<?= e($c->id) ?>"><?= e($c->name) ?></a>
                                    <?php if ($c->notes): ?><div class="small text-muted text-truncate notes-max"><?= e($c->notes) ?></div><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="nowrap"><?= e($c->phone ?? '—') ?></td>
                        <td><?= e($c->email ?? '—') ?></td>
                        <td class="mono"><?= e($c->vatNumber ?? '—') ?></td>
                        <td class="num"><a href="/customers/<?= e($c->id) ?>" class="btn btn-sm btn-outline-secondary"><?= icon('chevron-right') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
