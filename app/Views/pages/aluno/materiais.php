<?php
$cursos = $cursos ?? [];
$disciplinas = $disciplinas ?? [];
$tipos = $tipos ?? ['todos', 'video', 'drive', 'excel', 'doc', 'link'];
$materiais = $materiais ?? [];
$cursoSelecionado = (int) ($cursoSelecionado ?? 0);
$disciplinaSelecionada = (int) ($disciplinaSelecionada ?? -1);
$tipoSelecionado = (string) ($tipoSelecionado ?? 'todos');

$rotulosTipos = [
    'video' => ['badge' => 'bg-danger', 'icone' => 'bi-camera-video', 'rotulo' => 'Vídeo'],
    'drive' => ['badge' => 'bg-primary', 'icone' => 'bi-file-earmark-pdf', 'rotulo' => 'PDF'],
    'excel' => ['badge' => 'bg-success', 'icone' => 'bi-file-earmark-excel', 'rotulo' => 'Excel'],
    'doc' => ['badge' => 'bg-info text-dark', 'icone' => 'bi-file-earmark-word', 'rotulo' => 'DOC'],
    'link' => ['badge' => 'bg-success', 'icone' => 'bi-link-45deg', 'rotulo' => 'Link'],
];

$grupos = [];
foreach ($materiais as $material) {
    $idDisciplina = (int) ($material['id_disciplina'] ?? 0);
    $grupos[$idDisciplina]['nome'] = $idDisciplina > 0
        ? (string) ($material['disciplina_nome'] ?? 'Disciplina')
        : 'Secretaria';
    $grupos[$idDisciplina]['itens'][] = $material;
}
uksort($grupos, static fn (int $a, int $b): int => $a === 0 ? -1 : ($b === 0 ? 1 : strcmp((string) ($grupos[$a]['nome'] ?? ''), (string) ($grupos[$b]['nome'] ?? ''))));
?>
<section class="py-4" style="margin-top: 20px;">
  <div class="container">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; box-shadow: var(--card-shadow);">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h4 class="mb-1"><i class="bi bi-folder2 me-2"></i>Materiais do Curso</h4>
          <p class="text-muted small mb-0">Selecione um curso e filtre os materiais por disciplina e tipo de recurso.</p>
        </div>
      </div>

      <?php if (empty($cursos)): ?>
        <div class="alert alert-info mb-0">
          <i class="bi bi-inbox me-1"></i>Você ainda não possui cursos matriculados.
        </div>
      <?php else: ?>
        <form method="get" action="/aluno/materiais" class="row g-3 align-items-end mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-semibold" for="materialCurso">Curso</label>
            <select class="form-select" id="materialCurso" name="curso_id" onchange="this.form.elements['disciplina_id'].value=''; this.form.elements['tipo'].value='todos'; this.form.submit();">
              <?php foreach ($cursos as $curso): ?>
                <?php $idCurso = (int) ($curso['id'] ?? 0); ?>
                <option value="<?= $idCurso ?>"<?= $idCurso === $cursoSelecionado ? ' selected' : '' ?>>
                  <?= htmlspecialchars((string) ($curso['nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold" for="materialDisciplina">Disciplina</label>
            <select class="form-select" id="materialDisciplina" name="disciplina_id" onchange="this.form.submit()">
              <option value=""<?= $disciplinaSelecionada < 0 ? ' selected' : '' ?>>Todas as disciplinas</option>
              <?php foreach ($disciplinas as $idDisciplina => $nomeDisciplina): ?>
                <option value="<?= (int) $idDisciplina ?>"<?= (int) $idDisciplina === $disciplinaSelecionada ? ' selected' : '' ?>>
                  <?= htmlspecialchars((string) $nomeDisciplina, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold" for="materialTipo">Tipo de recurso</label>
            <select class="form-select" id="materialTipo" name="tipo" onchange="this.form.submit()">
              <?php foreach ($tipos as $tipo): ?>
                <option value="<?= htmlspecialchars((string) $tipo, ENT_QUOTES, 'UTF-8') ?>"<?= (string) $tipo === $tipoSelecionado ? ' selected' : '' ?>>
                  <?= $tipo === 'todos' ? 'Todos os tipos' : htmlspecialchars(ucfirst((string) $tipo), ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filtrar</button>
          </div>
        </form>

        <?php if (empty($grupos)): ?>
          <div class="alert alert-light border mb-0">
            <i class="bi bi-inbox me-1"></i>Nenhum material encontrado para os filtros selecionados.
            <a class="alert-link" href="/aluno/materiais?curso_id=<?= $cursoSelecionado ?>">Limpar filtros</a>.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th><i class="bi bi-card-text me-1"></i>Título</th>
                  <th><i class="bi bi-book me-1"></i>Disciplina</th>
                  <th style="width:130px;"><i class="bi bi-tag me-1"></i>Tipo</th>
                  <th style="width:110px;" class="text-center"><i class="bi bi-eye me-1"></i>Visualizado</th>
                  <th style="width:150px;"><i class="bi bi-box-arrow-up-right me-1"></i>Acesso</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($grupos as $idGrupo => $grupo): ?>
                  <tr class="table-light">
                    <td colspan="5" class="fw-semibold">
                      <?php if ((int) $idGrupo === 0): ?>
                        <span class="badge bg-secondary me-1"><i class="bi bi-briefcase me-1"></i>Secretaria</span>
                      <?php endif; ?>
                      <?= htmlspecialchars((string) $grupo['nome'], ENT_QUOTES, 'UTF-8') ?>
                      <span class="text-muted small fw-normal ms-1"><?= count($grupo['itens']) ?> material(is)</span>
                    </td>
                  </tr>
                  <?php foreach ($grupo['itens'] as $material): ?>
                    <?php
                      $tipo = (string) ($material['tipo'] ?? '');
                      $rotulo = $rotulosTipos[$tipo] ?? ['badge' => 'bg-secondary', 'icone' => 'bi-file-earmark', 'rotulo' => ucfirst($tipo ?: 'Arquivo')];
                      $visualizado = (int) ($material['visualizado'] ?? 0) === 1;
                      $idMaterial = (int) ($material['id'] ?? 0);
                      $disciplinaNome = (int) $idGrupo === 0 ? 'Secretaria' : (string) ($material['disciplina_nome'] ?? '-');
                    ?>
                    <tr>
                      <td><?= htmlspecialchars((string) ($material['titulo'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-break small"><?= htmlspecialchars($disciplinaNome, ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <span class="badge <?= $rotulo['badge'] ?>"><i class="bi <?= $rotulo['icone'] ?> me-1"></i><?= htmlspecialchars((string) $rotulo['rotulo'], ENT_QUOTES, 'UTF-8') ?></span>
                      </td>
                      <td class="text-center">
                        <i class="bi bi-check2-square fs-5 <?= $visualizado ? 'text-success' : 'text-danger' ?>"
                           title="<?= $visualizado ? 'Visualizado' : 'Não visualizado' ?>"
                           aria-label="<?= $visualizado ? 'Visualizado' : 'Não visualizado' ?>"></i>
                      </td>
                      <td>
                        <?php if ($tipo === 'video'): ?>
                          <a href="/aluno/video?id=<?= $idMaterial ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-camera-reels me-1"></i>Assistir</a>
                        <?php elseif (in_array($tipo, ['drive', 'excel', 'doc'], true)): ?>
                          <a href="/aluno/drive?id=<?= $idMaterial ?>" class="btn btn-sm btn-outline-primary"><i class="bi <?= $rotulo['icone'] ?> me-1"></i>Visualizar</a>
                        <?php else: ?>
                          <a href="<?= htmlspecialchars((string) ($material['link'] ?? '#'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Abrir</a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
