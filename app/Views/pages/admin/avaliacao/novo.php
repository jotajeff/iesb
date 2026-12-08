<?php
$cursos = $cursos ?? [];
?>
<section class="container py-4">
  <div class="bg-white border rounded-3 p-4 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h4 class="mb-1"><i class="bi bi-clipboard-check me-2"></i>Nova Avaliação</h4>
        <p class="text-muted small mb-0">Selecione o curso e a disciplina que será avaliada.</p>
      </div>
      <a class="btn btn-outline-secondary btn-sm" href="/admin/avaliacoes">
        <i class="bi bi-arrow-left me-1"></i>Voltar
      </a>
    </div>

    <form method="post" action="/admin/avaliacoes/salvar" class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="avaliacaoCurso">Curso <span class="text-danger">*</span></label>
        <select class="form-select" id="avaliacaoCurso" name="id_curso" required>
          <option value="">Selecione o curso</option>
          <?php foreach ($cursos as $curso): ?>
            <option value="<?= (int) ($curso['id'] ?? 0) ?>">
              <?= htmlspecialchars((string) ($curso['nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="avaliacaoDisciplina">Disciplina <span class="text-danger">*</span></label>
        <select class="form-select" id="avaliacaoDisciplina" name="id_disciplina" required disabled>
          <option value="">Selecione o curso primeiro</option>
        </select>
        <div class="form-text">As disciplinas são carregadas conforme o curso selecionado.</div>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Salvar</button>
        <a class="btn btn-outline-secondary" href="/admin/avaliacoes">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var selCurso = document.getElementById('avaliacaoCurso');
  var selDisciplina = document.getElementById('avaliacaoDisciplina');
  if (!selCurso || !selDisciplina) return;

  function limparDisciplinas(mensagem) {
    selDisciplina.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = '';
    opt.textContent = mensagem || 'Selecione o curso primeiro';
    selDisciplina.appendChild(opt);
    selDisciplina.disabled = true;
  }

  function carregarDisciplinas(idCurso) {
    limparDisciplinas();
    if (!idCurso) return;

    fetch('/admin/avaliacoes/disciplinas?id_curso=' + encodeURIComponent(idCurso))
      .then(function (r) { return r.json(); })
      .then(function (itens) {
        selDisciplina.innerHTML = '';
        if (!Array.isArray(itens) || itens.length === 0) {
          limparDisciplinas('Nenhuma disciplina cadastrada neste curso');
          return;
        }

        var optSelecione = document.createElement('option');
        optSelecione.value = '';
        optSelecione.textContent = 'Selecione a disciplina';
        selDisciplina.appendChild(optSelecione);

        itens.forEach(function (d) {
          var opt = document.createElement('option');
          opt.value = d.id;
          opt.textContent = d.nome;
          selDisciplina.appendChild(opt);
        });
        selDisciplina.disabled = false;
      })
      .catch(function () {
        limparDisciplinas('Erro ao carregar as disciplinas');
      });
  }

  selCurso.addEventListener('change', function () {
    carregarDisciplinas(selCurso.value);
  });
});
</script>
