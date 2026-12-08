<?php
$matriculas = is_array($matriculas ?? null) ? $matriculas : [];
$turmas = is_array($turmas ?? null) ? $turmas : [];
$trocas = is_array($trocas ?? null) ? $trocas : [];
$podeTrocar = !empty($matriculas) && !empty($turmas);

$turmasPorCurso = [];
foreach ($turmas as $turma) {
    $cursoNome = trim((string) ($turma['curso_nome'] ?? ''));
    $cursoNome = $cursoNome !== '' ? $cursoNome : 'Sem curso';
    $turmasPorCurso[$cursoNome][] = $turma;
}
ksort($turmasPorCurso, SORT_NATURAL | SORT_FLAG_CASE);
?>
<section class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h4 class="mb-1"><i class="bi bi-arrow-left-right me-2"></i>Troca de Turmas</h4>
      <p class="text-muted mb-0">Transfira um aluno de turma e acompanhe o histórico das trocas realizadas.</p>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-12 col-xl-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white">
          <strong><i class="bi bi-person-check me-2"></i>Nova troca</strong>
        </div>
        <div class="card-body">
          <?php if (!$podeTrocar): ?>
            <div class="alert alert-warning mb-0">
              <i class="bi bi-exclamation-triangle me-1"></i>É necessário ter matrículas ativas e turmas ativas para realizar uma troca.
            </div>
          <?php else: ?>
            <form method="post" action="/admin/troca/trocar" class="row g-3" id="trocaForm">
              <div class="col-12">
                <label class="form-label" for="trocaMatricula">Aluno / matrícula <span class="text-danger">*</span></label>
                <select class="form-select" name="id_matricula" id="trocaMatricula" required>
                  <option value="">Selecione o aluno</option>
                  <?php foreach ($matriculas as $matricula): ?>
                    <?php
                    $matriculaId = (int) ($matricula['id'] ?? 0);
                    $alunoNome = trim((string) ($matricula['aluno_nome'] ?? '-'));
                    $cursoNome = trim((string) ($matricula['curso_nome'] ?? '-'));
                    $turmaNome = trim((string) ($matricula['turma_nome'] ?? '-'));
                    $turmaAtualId = (int) ($matricula['id_turma'] ?? 0);
                    $numero = trim((string) ($matricula['numero'] ?? ''));
                    $rotulo = $alunoNome . ' — ' . $cursoNome . ' / ' . $turmaNome;
                    if ($numero !== '') {
                        $rotulo .= ' — matrícula ' . $numero;
                    }
                    ?>
                    <option
                      value="<?= $matriculaId ?>"
                      data-aluno="<?= htmlspecialchars($alunoNome, ENT_QUOTES, 'UTF-8') ?>"
                      data-curso="<?= htmlspecialchars($cursoNome, ENT_QUOTES, 'UTF-8') ?>"
                      data-turma="<?= htmlspecialchars($turmaNome, ENT_QUOTES, 'UTF-8') ?>"
                      data-turma-id="<?= $turmaAtualId ?>">
                      <?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-12 d-none" id="trocaResumo">
                <div class="border rounded-3 p-3 bg-light">
                  <div class="small text-muted text-uppercase fw-bold mb-2">Situação atual</div>
                  <div><strong>Aluno:</strong> <span id="trocaResumoAluno">-</span></div>
                  <div><strong>Curso:</strong> <span id="trocaResumoCurso">-</span></div>
                  <div><strong>Turma:</strong> <span id="trocaResumoTurma">-</span></div>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label" for="trocaTurmaDestino">Turma de destino <span class="text-danger">*</span></label>
                <select class="form-select" name="id_turma_destino" id="trocaTurmaDestino" required>
                  <option value="">Selecione a turma de destino</option>
                  <?php foreach ($turmasPorCurso as $cursoNome => $turmasDoCurso): ?>
                    <optgroup label="<?= htmlspecialchars($cursoNome, ENT_QUOTES, 'UTF-8') ?>">
                      <?php foreach ($turmasDoCurso as $turma): ?>
                        <?php $turmaId = (int) ($turma['id'] ?? 0); ?>
                        <option value="<?= $turmaId ?>">
                          <?= htmlspecialchars((string) ($turma['nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </optgroup>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">A turma atual do aluno fica indisponível após selecionar a matrícula.</div>
              </div>

              <div class="col-12">
                <label class="form-label" for="trocaMotivo">Motivo da troca <span class="text-danger">*</span></label>
                <textarea class="form-control" name="motivo" id="trocaMotivo" rows="3" maxlength="100" required placeholder="Ex: Alteração de horário, mudança de nível, turma lotada..."></textarea>
                <div class="form-text">Máximo de 100 caracteres.</div>
              </div>

              <div class="col-12">
                <button class="btn btn-primary w-100" type="submit">
                  <i class="bi bi-arrow-left-right me-1"></i>Confirmar troca
                </button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-7">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <strong><i class="bi bi-clock-history me-2"></i>Alunos que realizaram troca</strong>
          <span class="badge bg-secondary"><?= count($trocas) ?></span>
        </div>
        <div class="card-body p-0">
          <?php if (empty($trocas)): ?>
            <div class="p-4 text-muted">
              <i class="bi bi-inbox me-1"></i>Nenhuma troca de turma registrada.
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-striped table-hover table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Aluno</th>
                    <th>Origem</th>
                    <th>Destino</th>
                    <th>Motivo</th>
                    <th>Data</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($trocas as $troca): ?>
                    <?php
                    $dataTroca = (string) ($troca['created_at'] ?? '');
                    $dataFormatada = $dataTroca !== '' ? date('d/m/Y H:i', strtotime($dataTroca)) : '-';
                    ?>
                    <tr>
                      <td><?= (int) ($troca['id'] ?? 0) ?></td>
                      <td>
                        <a href="/admin/alunos/show?id=<?= (int) ($troca['id_aluno'] ?? 0) ?>" class="text-decoration-none fw-semibold">
                          <?= htmlspecialchars((string) ($troca['aluno_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                      </td>
                      <td>
                        <span class="text-muted small"><?= htmlspecialchars((string) ($troca['curso_origem_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span><br>
                        <?= htmlspecialchars((string) ($troca['turma_origem_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                      </td>
                      <td>
                        <span class="text-muted small"><?= htmlspecialchars((string) ($troca['curso_destino_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span><br>
                        <?= htmlspecialchars((string) ($troca['turma_destino_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                      </td>
                      <td><?= htmlspecialchars((string) ($troca['motivo'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-nowrap"><?= htmlspecialchars($dataFormatada, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var selectMatricula = document.getElementById('trocaMatricula');
  var selectTurma = document.getElementById('trocaTurmaDestino');
  var resumo = document.getElementById('trocaResumo');

  if (!selectMatricula || !selectTurma || !resumo) return;

  function atualizarResumo() {
    var option = selectMatricula.options[selectMatricula.selectedIndex];
    var temMatricula = option && option.value !== '';
    var turmaAtualId = temMatricula ? (option.getAttribute('data-turma-id') || '') : '';

    Array.prototype.forEach.call(selectTurma.options, function (item) {
      item.disabled = item.value !== '' && item.value === turmaAtualId;
    });

    if (!temMatricula) {
      resumo.classList.add('d-none');
      selectTurma.value = '';
      return;
    }

    if (selectTurma.value === turmaAtualId) {
      selectTurma.value = '';
    }

    document.getElementById('trocaResumoAluno').textContent = option.getAttribute('data-aluno') || '-';
    document.getElementById('trocaResumoCurso').textContent = option.getAttribute('data-curso') || '-';
    document.getElementById('trocaResumoTurma').textContent = option.getAttribute('data-turma') || '-';
    resumo.classList.remove('d-none');
  }

  selectMatricula.addEventListener('change', atualizarResumo);
  atualizarResumo();
})();
</script>
