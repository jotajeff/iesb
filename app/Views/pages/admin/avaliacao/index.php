<?php
$avaliacoes = $avaliacoes ?? [];
$podeInserir = $podeInserir ?? false;

$formatarData = static function (?string $valor): string {
    $valor = trim((string) $valor);
    if ($valor === '' || $valor === '0000-00-00 00:00:00') {
        return '-';
    }

    try {
        return (new \DateTime($valor))->format('d/m/Y H:i');
    } catch (\Throwable) {
        return '-';
    }
};
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h4 class="mb-1"><i class="bi bi-clipboard-check me-2"></i>Avaliações</h4>
        <p class="text-muted small mb-0">Avaliações por curso e disciplina.</p>
      </div>
      <?php if ($podeInserir): ?>
        <a class="btn btn-primary btn-sm" href="/admin/avaliacoes/novo">
          <i class="bi bi-plus-circle me-1"></i>Nova avaliação
        </a>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-sm align-middle">
        <thead>
          <tr>
            <th style="width:5rem;"><i class="bi bi-hash"></i></th>
            <th><i class="bi bi-journal-bookmark me-1"></i>Curso</th>
            <th><i class="bi bi-book me-1"></i>Disciplina</th>
            <th style="width:11rem;"><i class="bi bi-list-check me-1"></i>Critério</th>
            <th style="width:11rem;"><i class="bi bi-calendar-event me-1"></i>Criada em</th>
            <th style="width:14rem;" class="text-end"><i class="bi bi-gear me-1"></i>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($avaliacoes)): ?>
            <tr>
              <td colspan="6" class="text-muted py-4 text-center">
                <i class="bi bi-inbox me-1"></i>Nenhuma avaliação cadastrada.
              </td>
            </tr>
          <?php endif; ?>

          <?php foreach ($avaliacoes as $avaliacao): ?>
            <?php
            $id = (int) ($avaliacao['id'] ?? 0);
            $cursoNome = trim((string) ($avaliacao['curso_nome'] ?? ''));
            $disciplinaNome = trim((string) ($avaliacao['disciplina_nome'] ?? ''));
            $criterio = $avaliacao['criterio'] ?? null;
            $criterio = $criterio === null ? null : (int) $criterio;
            ?>
            <tr>
              <td><?= $id ?></td>
              <td class="text-break"><?= htmlspecialchars($cursoNome !== '' ? $cursoNome : '-', ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-break"><?= htmlspecialchars($disciplinaNome !== '' ? $disciplinaNome : '-', ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <?php if (in_array($criterio, [1, 2, 3], true)): ?>
                  <span class="badge bg-success"><i class="bi bi-list-check me-1"></i>Critério <?= $criterio ?></span>
                <?php else: ?>
                  <span class="badge bg-danger"><i class="bi bi-ban me-1"></i>Sem critério</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($formatarData($avaliacao['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <?php if ($podeInserir): ?>
                    <a
                      class="btn btn-outline-primary btn-sm"
                      href="/admin/avaliacoes/<?= $id ?>/lancar"
                      title="Lançar notas dos alunos">
                      <i class="bi bi-pencil-square"></i>
                    </a>
                    <a
                      class="btn btn-outline-info btn-sm"
                      href="/admin/avaliacoes/<?= $id ?>/criterio"
                      title="Definir critério da avaliação">
                      <i class="bi bi-list-check me-1"></i>Critério
                    </a>
                  <?php endif; ?>
                  <a
                    class="btn btn-outline-secondary btn-sm"
                    href="/admin/avaliacoes/<?= $id ?>/notas"
                    title="Ver alunos e notas lançadas">
                    <i class="bi bi-eye"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
