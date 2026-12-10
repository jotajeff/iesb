<?php
$avaliacao = $avaliacao ?? [];
$criterioAtual = $criterioAtual ?? null;
$idAvaliacao = (int) ($avaliacao['id'] ?? 0);
$cursoNome = trim((string) ($avaliacao['curso_nome'] ?? ''));
$disciplinaNome = trim((string) ($avaliacao['disciplina_nome'] ?? ''));
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h4 class="mb-1"><i class="bi bi-list-check me-2"></i>Critério da Avaliação</h4>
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

    <form method="post" action="/admin/avaliacoes/criterio/salvar" class="row g-3">
      <input type="hidden" name="id_avaliacao" value="<?= $idAvaliacao ?>">
      <div class="col-md-6">
        <label class="form-label" for="avaliacaoCriterio">Critério <span class="text-danger">*</span></label>
        <select class="form-select" id="avaliacaoCriterio" name="criterio" required>
          <option value="">Selecione o critério</option>
          <?php foreach ([1, 2, 3] as $opcao): ?>
            <option value="<?= $opcao ?>"<?= $criterioAtual === $opcao ? ' selected' : '' ?>>Critério <?= $opcao ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Defina o critério desta avaliação entre as opções 1, 2 e 3.</div>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Salvar</button>
        <a class="btn btn-outline-secondary" href="/admin/avaliacoes">Cancelar</a>
      </div>
    </form>
  </div>
</section>
