<?php
$avaliacoes = is_array($avaliacoes ?? null) ? $avaliacoes : [];

$formatarNota = static function (mixed $valor): string {
    if ($valor === null) {
        return '-';
    }

    $numero = round((float) $valor, 1);
    if (floor($numero) === $numero) {
        return (string) (int) $numero;
    }

    return number_format($numero, 1, ',', '');
};

$formatarData = static function (?string $valor): string {
    $valor = trim((string) $valor);
    if ($valor === '' || $valor === '0000-00-00 00:00:00') {
        return '-';
    }

    try {
        return (new \DateTime($valor))->format('d/m/Y');
    } catch (\Throwable) {
        return '-';
    }
};

$grupos = [];
$maxNotas = 1;
foreach ($avaliacoes as $avaliacao) {
    $criterio = (int) ($avaliacao['criterio'] ?? 0);
    $quantidadeNotas = in_array($criterio, [1, 2, 3], true) ? $criterio : 1;
    $maxNotas = max($maxNotas, $quantidadeNotas);

    $curso = trim((string) ($avaliacao['curso_nome'] ?? ''));
    $curso = $curso !== '' ? $curso : 'Curso não identificado';
    $grupos[$curso][] = $avaliacao;
}
?>
<section class="py-4" style="margin-top: 20px;">
  <div class="container">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; box-shadow: var(--card-shadow);">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h4 class="mb-1"><i class="bi bi-clipboard-data me-2"></i>Minhas Avaliações</h4>
          <p class="text-muted small mb-0">Consulte as notas lançadas e a média de cada avaliação.</p>
        </div>
      </div>

      <?php if (empty($grupos)): ?>
        <p class="text-muted mb-0"><i class="bi bi-inbox me-1"></i>Nenhuma avaliação disponível para você.</p>
      <?php else: ?>
        <?php foreach ($grupos as $cursoNome => $itens): ?>
          <h5 class="mb-3 mt-4"><i class="bi bi-journal-bookmark me-2"></i><?= htmlspecialchars($cursoNome, ENT_QUOTES, 'UTF-8') ?></h5>
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle">
              <thead>
                <tr>
                  <th><i class="bi bi-book me-1"></i>Disciplina</th>
                  <th style="width:8rem;" class="text-center"><i class="bi bi-calendar-event me-1"></i>Data</th>
                  <th style="width:7rem;" class="text-center"><i class="bi bi-1-circle me-1"></i>Nota 1</th>
                  <?php if ($maxNotas >= 2): ?>
                    <th style="width:7rem;" class="text-center"><i class="bi bi-2-circle me-1"></i>Nota 2</th>
                  <?php endif; ?>
                  <?php if ($maxNotas >= 3): ?>
                    <th style="width:7rem;" class="text-center"><i class="bi bi-3-circle me-1"></i>Nota 3</th>
                  <?php endif; ?>
                  <th style="width:7rem;" class="text-center"><i class="bi bi-calculator me-1"></i>Média</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($itens as $item): ?>
                  <?php
                  $criterio = (int) ($item['criterio'] ?? 0);
                  $quantidadeNotas = in_array($criterio, [1, 2, 3], true) ? $criterio : 1;
                  $nota1 = $item['nota_1'] ?? null;
                  $nota2 = $item['nota_2'] ?? null;
                  $nota3 = $item['nota_3'] ?? null;
                  if ($nota3 !== null && (float) $nota3 <= 0) {
                      $nota3 = null;
                  }
                  $notas = [$nota1];
                  if ($quantidadeNotas >= 2) {
                      $notas[] = $nota2;
                  }
                  if ($quantidadeNotas >= 3) {
                      $notas[] = $nota3;
                  }
                  $media = null;
                  if (!in_array(null, $notas, true)) {
                      $soma = 0.0;
                      foreach ($notas as $nota) {
                          $soma += (float) $nota;
                      }
                      $media = $soma / count($notas);
                  }
                  $disciplina = trim((string) ($item['disciplina_nome'] ?? ''));
                  ?>
                  <tr>
                    <td class="text-break"><?= htmlspecialchars($disciplina !== '' ? $disciplina : '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-center"><?= htmlspecialchars($formatarData($item['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-center">
                      <?php if ($nota1 === null): ?>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis">Aguardando</span>
                      <?php else: ?>
                        <?= htmlspecialchars($formatarNota($nota1), ENT_QUOTES, 'UTF-8') ?>
                      <?php endif; ?>
                    </td>
                    <?php if ($maxNotas >= 2): ?>
                      <td class="text-center">
                        <?php if ($quantidadeNotas < 2): ?>
                          <span class="text-muted" title="Não se aplica a este critério">-</span>
                        <?php elseif ($nota2 === null): ?>
                          <span class="badge bg-secondary-subtle text-secondary-emphasis">Aguardando</span>
                        <?php else: ?>
                          <?= htmlspecialchars($formatarNota($nota2), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                      </td>
                    <?php endif; ?>
                    <?php if ($maxNotas >= 3): ?>
                      <td class="text-center">
                        <?php if ($quantidadeNotas < 3): ?>
                          <span class="text-muted" title="Não se aplica a este critério">-</span>
                        <?php elseif ($nota3 === null): ?>
                          <span class="badge bg-secondary-subtle text-secondary-emphasis">Aguardando</span>
                        <?php else: ?>
                          <?= htmlspecialchars($formatarNota($nota3), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                      </td>
                    <?php endif; ?>
                    <td class="text-center">
                      <?php if ($media === null): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis">Em andamento</span>
                      <?php else: ?>
                        <span class="badge <?= $media >= 6 ? 'bg-success' : 'bg-danger' ?>">
                          <?= htmlspecialchars($formatarNota($media), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
