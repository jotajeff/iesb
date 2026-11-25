<?php
$observacoes = $observacoes ?? [];
$podeInserir = $podeInserir ?? false;
$podeEditar = $podeEditar ?? false;

$renderIcone = static function (string $icone): string {
    $icone = trim($icone);

    if ($icone === '') {
        return '<i class="bi bi-dash-circle text-muted" title="Sem ícone"></i>';
    }

    if (preg_match('/^(?:bi\s+)?(bi-[a-z0-9-]+)$/i', $icone, $matches) === 1) {
        $classe = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
        return '<i class="bi ' . $classe . ' fs-5 text-primary" title="' . $classe . '"></i>';
    }

    $texto = htmlspecialchars($icone, ENT_QUOTES, 'UTF-8');
    return '<span class="fs-5 text-primary" title="' . $texto . '">' . $texto . '</span>';
};
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h4 class="mb-1"><i class="bi bi-chat-left-text me-2"></i>Observações de Disciplinas</h4>
        <p class="text-muted small mb-0">Cadastre as observações e os ícones exibidos junto às disciplinas.</p>
      </div>
      <?php if ($podeInserir): ?>
        <a class="btn btn-primary btn-sm" href="/admin/config/disciplina-obs/novo">
          <i class="bi bi-plus-circle me-1"></i>Nova observação
        </a>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-sm align-middle">
        <thead>
          <tr>
            <th style="width:5rem;"><i class="bi bi-hash"></i></th>
            <th><i class="bi bi-card-text me-1"></i>Observação</th>
            <th style="width:9rem;" class="text-end"><i class="bi bi-gear me-1"></i>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($observacoes)): ?>
            <tr>
              <td colspan="3" class="text-muted py-4 text-center">
                <i class="bi bi-inbox me-1"></i>Nenhuma observação cadastrada.
              </td>
            </tr>
          <?php endif; ?>

          <?php foreach ($observacoes as $observacao): ?>
            <?php
            $id = (int) ($observacao['id'] ?? 0);
            $texto = trim((string) ($observacao['observacao'] ?? ''));
            $icone = (string) ($observacao['icone'] ?? '');
            ?>
            <tr>
              <td><?= $id ?></td>
              <td class="text-break">
                <div class="d-flex align-items-center gap-2">
                  <span class="flex-shrink-0"><?= $renderIcone($icone) ?></span>
                  <span><?= htmlspecialchars($texto !== '' ? $texto : '-', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
              </td>
              <td class="text-end">
                <?php if ($podeEditar): ?>
                  <a class="btn btn-outline-secondary btn-sm" href="/admin/config/disciplina-obs/editar?id=<?= $id ?>">
                    <i class="bi bi-pencil-square me-1"></i>Editar
                  </a>
                <?php else: ?>
                  <span class="text-muted small">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
