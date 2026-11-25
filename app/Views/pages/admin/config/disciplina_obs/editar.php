<?php
$item = $item ?? null;
$id = (int) ($item['id'] ?? 0);
$observacao = trim((string) ($item['observacao'] ?? ''));
$icone = trim((string) ($item['icone'] ?? ''));
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h4 class="mb-1">
          <i class="bi bi-chat-left-text me-2"></i><?= $item ? 'Editar Observação' : 'Nova Observação' ?>
        </h4>
        <p class="text-muted small mb-0">Informe o texto e o ícone que serão associados à disciplina.</p>
      </div>
      <a class="btn btn-outline-secondary btn-sm" href="/admin/config/disciplina-obs">
        <i class="bi bi-arrow-left me-1"></i>Voltar
      </a>
    </div>

    <form method="post" action="/admin/config/disciplina-obs/salvar" class="row g-3">
      <?php if ($id > 0): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
      <?php endif; ?>

      <div class="col-md-8">
        <label class="form-label" for="disciplinaObsObservacao">Observação <span class="text-danger">*</span></label>
        <input
          type="text"
          class="form-control"
          id="disciplinaObsObservacao"
          name="observacao"
          value="<?= htmlspecialchars($observacao, ENT_QUOTES, 'UTF-8') ?>"
          maxlength="50"
          required>
        <div class="form-text">Máximo de 50 caracteres.</div>
      </div>

      <div class="col-md-4">
        <label class="form-label" for="disciplinaObsIcone">Ícone <span class="text-danger">*</span></label>
        <input
          type="text"
          class="form-control"
          id="disciplinaObsIcone"
          name="icone"
          value="<?= htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') ?>"
          maxlength="50"
          placeholder="bi-star"
          required>
        <div class="form-text">Classe do Bootstrap Icons ou símbolo, com até 50 caracteres.</div>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Salvar</button>
        <a class="btn btn-outline-secondary" href="/admin/config/disciplina-obs">Cancelar</a>
      </div>
    </form>
  </div>
</section>
