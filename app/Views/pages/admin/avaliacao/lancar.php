<?php
$avaliacao = $avaliacao ?? [];
$alunos = $alunos ?? [];
$criterio = $criterio ?? null;
$criterio = $criterio === null ? null : (int) $criterio;
$quantidadeNotas = in_array($criterio, [1, 2, 3], true) ? $criterio : 1;
$idAvaliacao = (int) ($avaliacao['id'] ?? 0);
$cursoNome = trim((string) ($avaliacao['curso_nome'] ?? ''));
$disciplinaNome = trim((string) ($avaliacao['disciplina_nome'] ?? ''));
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h4 class="mb-1"><i class="bi bi-pencil-square me-2"></i>Lançar Notas</h4>
        <p class="text-muted small mb-0">
          <?= htmlspecialchars($cursoNome !== '' ? $cursoNome : 'Curso não identificado', ENT_QUOTES, 'UTF-8') ?>
          <?php if ($disciplinaNome !== ''): ?>
            — <?= htmlspecialchars($disciplinaNome, ENT_QUOTES, 'UTF-8') ?>
          <?php endif; ?>
        </p>
      </div>
      <a class="btn btn-outline-secondary btn-sm" href="/admin/avaliacoes">
        <i class="bi bi-arrow-left me-1"></i>Voltar
      </a>
    </div>

    <?php if ($criterio === null): ?>
      <div class="alert alert-info d-flex align-items-center gap-2 py-2 px-3 small mb-4">
        <i class="bi bi-info-circle fs-5"></i>
        <div>
          Nenhum critério definido para esta avaliação. Apenas a <strong>nota 1</strong> será exibida.
          <a class="alert-link" href="/admin/avaliacoes/<?= $idAvaliacao ?>/criterio">Definir critério</a>.
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 small mb-4">
        <i class="bi bi-list-check fs-5"></i>
        <div>
          <strong>Critério <?= $quantidadeNotas ?></strong> —
          <?= $quantidadeNotas === 1 ? 'apenas nota 1' : ($quantidadeNotas === 2 ? 'notas 1 e 2' : 'notas 1, 2 e 3') ?>.
          Somente a nota 1 é obrigatória; as demais podem ser lançadas depois.
        </div>
      </div>
    <?php endif; ?>

    <?php if (empty($alunos)): ?>
      <div class="alert alert-warning mb-0">
        <i class="bi bi-exclamation-triangle me-1"></i>Nenhum aluno matriculado neste curso.
      </div>
    <?php else: ?>
      <form method="post" action="/admin/avaliacoes/salvar-notas" class="row g-3">
        <input type="hidden" name="id_avaliacao" value="<?= $idAvaliacao ?>">

        <div class="col-md-6">
          <label class="form-label" for="avaliacaoAluno">Aluno <span class="text-danger">*</span></label>
          <select class="form-select" id="avaliacaoAluno" name="id_aluno" required>
            <option value="">Selecione o aluno</option>
            <?php foreach ($alunos as $aluno): ?>
              <?php
              $nota1Atual = $aluno['nota_1'] ?? null;
              $nota2Atual = $aluno['nota_2'] ?? null;
              $nota3Atual = $aluno['nota_3'] ?? null;
              ?>
              <option
                value="<?= (int) ($aluno['id_aluno'] ?? 0) ?>"
                data-nota1="<?= $nota1Atual === null ? '' : (float) $nota1Atual ?>"
                data-nota2="<?= $nota2Atual === null ? '' : (float) $nota2Atual ?>"
                data-nota3="<?= $nota3Atual === null || (float) $nota3Atual <= 0 ? '' : (float) $nota3Atual ?>">
                <?= htmlspecialchars((string) ($aluno['aluno_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">As notas já lançadas são preenchidas ao selecionar o aluno.</div>
        </div>

        <div class="col-md-3">
          <label class="form-label" for="avaliacaoNota1">Nota 1 <span class="text-danger">*</span></label>
          <input
            type="text"
            class="form-control"
            id="avaliacaoNota1"
            name="nota_1"
            inputmode="decimal"
            pattern="[0-9]+([.,][0-9]+)?"
            placeholder="0 a 10"
            maxlength="4"
            required>
          <div class="form-text">Obrigatória. Aceita decimais, ex.: 7.5 ou 7,5.</div>
        </div>

        <?php if ($quantidadeNotas >= 2): ?>
          <div class="col-md-3">
            <label class="form-label" for="avaliacaoNota2">Nota 2</label>
            <input
              type="text"
              class="form-control"
              id="avaliacaoNota2"
              name="nota_2"
              inputmode="decimal"
              pattern="[0-9]+([.,][0-9]+)?"
              placeholder="Lançar depois"
              maxlength="4">
            <div class="form-text">Opcional. Pode ser lançada em outro momento.</div>
          </div>
        <?php endif; ?>

        <?php if ($quantidadeNotas >= 3): ?>
          <div class="col-md-3">
            <label class="form-label" for="avaliacaoNota3">Nota 3</label>
            <input
              type="text"
              class="form-control"
              id="avaliacaoNota3"
              name="nota_3"
              inputmode="decimal"
              pattern="[0-9]+([.,][0-9]+)?"
              placeholder="Lançar depois"
              maxlength="4">
            <div class="form-text">Opcional. Pode ser lançada em outro momento.</div>
          </div>
        <?php endif; ?>

        <div class="col-12 d-flex flex-wrap gap-2">
          <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Lançar notas</button>
          <a class="btn btn-outline-secondary" href="/admin/avaliacoes">Cancelar</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var selAluno = document.getElementById('avaliacaoAluno');
  var nota1 = document.getElementById('avaliacaoNota1');
  var nota2 = document.getElementById('avaliacaoNota2');
  var nota3 = document.getElementById('avaliacaoNota3');
  if (!selAluno || !nota1) return;

  selAluno.addEventListener('change', function () {
    var opcao = selAluno.options[selAluno.selectedIndex];
    nota1.value = opcao ? (opcao.dataset.nota1 || '') : '';
    if (nota2) nota2.value = opcao ? (opcao.dataset.nota2 || '') : '';
    if (nota3) nota3.value = opcao ? (opcao.dataset.nota3 || '') : '';
  });
});
</script>
