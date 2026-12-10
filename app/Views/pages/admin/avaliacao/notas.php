<?php
$avaliacao = $avaliacao ?? [];
$alunos = $alunos ?? [];
$cursoNome = trim((string) ($avaliacao['curso_nome'] ?? ''));
$disciplinaNome = trim((string) ($avaliacao['disciplina_nome'] ?? ''));
$criterio = (int) ($avaliacao['criterio'] ?? 0);
$quantidadeNotas = in_array($criterio, [1, 2, 3], true) ? $criterio : 1;
$totalColunas = $quantidadeNotas + 3;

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
        return (new \DateTime($valor))->format('d/m/Y H:i');
    } catch (\Throwable) {
        return '-';
    }
};
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h4 class="mb-1"><i class="bi bi-eye me-2"></i>Alunos e Notas</h4>
        <p class="text-muted small mb-0">
          <?= htmlspecialchars($cursoNome !== '' ? $cursoNome : 'Curso não identificado', ENT_QUOTES, 'UTF-8') ?>
          <?php if ($disciplinaNome !== ''): ?>
            — <?= htmlspecialchars($disciplinaNome, ENT_QUOTES, 'UTF-8') ?>
          <?php endif; ?>
          · Critério <?= $quantidadeNotas ?>
        </p>
      </div>
      <a class="btn btn-outline-secondary btn-sm" href="/admin/avaliacoes">
        <i class="bi bi-arrow-left me-1"></i>Voltar
      </a>
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-sm align-middle">
        <thead>
          <tr>
            <th style="width:5rem;"><i class="bi bi-hash"></i></th>
            <th><i class="bi bi-person me-1"></i>Aluno</th>
            <th style="width:7rem;" class="text-center"><i class="bi bi-1-circle me-1"></i>Nota 1</th>
            <?php if ($quantidadeNotas >= 2): ?>
              <th style="width:7rem;" class="text-center"><i class="bi bi-2-circle me-1"></i>Nota 2</th>
            <?php endif; ?>
            <?php if ($quantidadeNotas >= 3): ?>
              <th style="width:7rem;" class="text-center"><i class="bi bi-3-circle me-1"></i>Nota 3</th>
            <?php endif; ?>
            <th style="width:7rem;" class="text-center"><i class="bi bi-calculator me-1"></i>Média</th>
            <th style="width:11rem;"><i class="bi bi-calendar-event me-1"></i>Lançada em</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($alunos)): ?>
            <tr>
              <td colspan="<?= $totalColunas ?>" class="text-muted py-4 text-center">
                <i class="bi bi-inbox me-1"></i>Nenhum aluno matriculado neste curso.
              </td>
            </tr>
          <?php endif; ?>

          <?php foreach ($alunos as $aluno): ?>
            <?php
            $nota1 = $aluno['nota_1'] ?? null;
            $nota2 = $aluno['nota_2'] ?? null;
            $nota3 = $aluno['nota_3'] ?? null;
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
            $lancada = $nota1 !== null || $nota2 !== null || $nota3 !== null;
            ?>
            <tr>
              <td><?= (int) ($aluno['id_aluno'] ?? 0) ?></td>
              <td class="text-break"><?= htmlspecialchars((string) ($aluno['aluno_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-center"><?= htmlspecialchars($formatarNota($nota1), ENT_QUOTES, 'UTF-8') ?></td>
              <?php if ($quantidadeNotas >= 2): ?>
                <td class="text-center"><?= htmlspecialchars($formatarNota($nota2), ENT_QUOTES, 'UTF-8') ?></td>
              <?php endif; ?>
              <?php if ($quantidadeNotas >= 3): ?>
                <td class="text-center"><?= htmlspecialchars($formatarNota($nota3), ENT_QUOTES, 'UTF-8') ?></td>
              <?php endif; ?>
              <td class="text-center">
                <?php if ($media === null): ?>
                  <span class="badge bg-secondary-subtle text-secondary-emphasis">Sem nota</span>
                <?php else: ?>
                  <?= htmlspecialchars($formatarNota($media), ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </td>
              <td><?= $lancada ? htmlspecialchars($formatarData($aluno['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
