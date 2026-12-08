<?php
$alunoData = is_array($aluno ?? null) ? $aluno : [];
$parcelasLista = is_array($parcelas ?? null) ? $parcelas : [];
$idAluno = (int) ($alunoData['id'] ?? 0);
$pagas = ['RECEBIDO', 'CONFIRMADO'];
$dataVencimentoSugerida = (string) ($dataVencimentoSugerida ?? date('Y-m-d'));
?>

<section class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <div class="text-muted small">Financeiro do aluno</div>
      <h1 class="h4 mb-1"><i class="bi bi-tools me-2"></i>Manutenção de parcelas</h1>
      <div class="text-muted"><?= htmlspecialchars((string) ($alunoData['nome'] ?? 'Aluno'), ENT_QUOTES, 'UTF-8') ?> · #<?= $idAluno ?></div>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/admin/alunos/show?id=<?= $idAluno ?>">
      <i class="bi bi-arrow-left me-1"></i>Voltar ao aluno
    </a>
  </div>

  <div class="alert alert-warning border mb-4">
    <div class="fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>Atenção</div>
    <div class="small">A ação cancela a cobrança no Asaas quando houver vínculo e inativa a parcela no ERP. Parcelas pagas ficam protegidas e não podem ser selecionadas.</div>
  </div>

  <?php if ($parcelasLista !== []): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <div class="fw-semibold mb-1"><i class="bi bi-plus-circle me-1"></i>Criar parcelas por bloco</div>
        <div class="small text-muted mb-3">Use blocos diferentes quando o valor das parcelas mudar. O ERP cria as parcelas e as respectivas cobranças no Asaas.</div>
        <form method="post" action="/admin/alunos/financeiro/manutencao/criar" class="row g-3">
          <input type="hidden" name="id_aluno" value="<?= $idAluno ?>">
          <div class="col-lg-4">
            <label class="form-label small fw-semibold">Matrícula / curso de referência</label>
            <select name="id_parcela_referencia" class="form-select" required>
              <?php foreach ($parcelasLista as $referencia): ?>
                <option value="<?= (int) ($referencia['id'] ?? 0) ?>">
                  <?= htmlspecialchars((string) ($referencia['curso_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> — <?= (int) ($referencia['id_matricula'] ?? 0) > 0 ? 'matrícula #' . (int) $referencia['id_matricula'] : 'sem matrícula' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold">Nº inicial</label>
            <input type="number" name="numero_inicial" class="form-control" min="1" max="120" value="2" required>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold">Qtd. no bloco</label>
            <input type="number" name="quantidade_bloco" class="form-control" min="1" max="120" value="1" required>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold">Total de parcelas</label>
            <input type="number" name="total_parcelas" class="form-control" min="1" max="120" value="24" required>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold">Intervalo (meses)</label>
            <input type="number" name="intervalo_meses" class="form-control" min="1" max="12" value="1" required>
          </div>
          <div class="col-sm-6 col-lg-3">
            <label class="form-label small fw-semibold">Valor por parcela</label>
            <input type="text" name="valor" class="form-control" inputmode="decimal" placeholder="0,00" required>
          </div>
          <div class="col-sm-6 col-lg-3">
            <label class="form-label small fw-semibold">Primeiro vencimento</label>
            <input type="date" name="data_vencimento_inicial" class="form-control" value="<?= htmlspecialchars($dataVencimentoSugerida, ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="col-lg-6 d-flex align-items-end justify-content-end">
            <button type="submit" class="btn btn-primary" onclick="return confirm('Criar este bloco de parcelas e gerar as cobranças no Asaas?');">
              <i class="bi bi-plus-lg me-1"></i>Criar bloco
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($parcelasLista === []): ?>
    <div class="alert alert-light border text-muted"><i class="bi bi-inbox me-1"></i>Nenhuma parcela ativa encontrada.</div>
  <?php else: ?>
    <form method="post" action="/admin/alunos/financeiro/manutencao/excluir" id="formManutencaoParcelas">
      <input type="hidden" name="id_aluno" value="<?= $idAluno ?>">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <div class="fw-semibold">Parcelas ativas</div>
            <div class="small text-muted">Selecione individualmente as cobranças que precisam ser removidas.</div>
          </div>
          <button type="submit" class="btn btn-danger btn-sm" id="btnExcluirParcelas" disabled>
            <i class="bi bi-trash3 me-1"></i>Excluir selecionadas
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 48px;"><span class="visually-hidden">Selecionar</span></th>
                <th>Curso / turma</th>
                <th>Parcela</th>
                <th>Vencimento</th>
                <th>Valor</th>
                <th>Situação</th>
                <th>Asaas</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($parcelasLista as $parcela): ?>
                <?php
                  $idParcela = (int) ($parcela['id'] ?? 0);
                  $status = (string) ($parcela['status'] ?? 'PENDENTE');
                  $paga = in_array($status, $pagas, true);
                  $vencimento = (string) ($parcela['data_vencimento'] ?? '');
                  $vencida = $vencimento !== '' && $vencimento < date('Y-m-d') && !$paga;
                  $labelStatus = $paga ? 'Paga' : ($status === 'CANCELADO' ? 'Cancelada' : ($vencida ? 'Vencida' : 'Pendente'));
                  $classeStatus = $paga ? 'success' : ($status === 'CANCELADO' ? 'secondary' : ($vencida ? 'danger' : 'warning'));
                ?>
                <tr>
                  <td>
                    <?php if (!$paga): ?>
                      <input class="form-check-input js-parcela" type="checkbox" name="ids_parcela[]" value="<?= $idParcela ?>" aria-label="Selecionar parcela <?= (int) ($parcela['numero_parcela'] ?? 0) ?>">
                    <?php else: ?>
                      <i class="bi bi-lock-fill text-muted" title="Parcela paga protegida"></i>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars((string) ($parcela['curso_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php if (!empty($parcela['turma_nome']) && (string) $parcela['turma_nome'] !== '-'): ?>
                      <div class="text-muted small"><i class="bi bi-people me-1"></i><?= htmlspecialchars((string) $parcela['turma_nome'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= (int) ($parcela['numero_parcela'] ?? 0) ?>ª de <?= (int) ($parcela['total_parcelas'] ?? 0) ?></td>
                  <td class="text-nowrap"><?= $vencimento !== '' ? htmlspecialchars((new \DateTime($vencimento))->format('d/m/Y'), ENT_QUOTES, 'UTF-8') : '-' ?></td>
                  <td class="text-nowrap">R$ <?= number_format((float) ($parcela['valor'] ?? 0), 2, ',', '.') ?></td>
                  <td><span class="badge bg-<?= $classeStatus ?><?= $classeStatus === 'warning' ? ' text-dark' : '' ?>"><?= $labelStatus ?></span></td>
                  <td class="small">
                    <?php if (!empty($parcela['asaas_payment'])): ?>
                      <span class="text-muted" title="<?= htmlspecialchars((string) $parcela['asaas_payment'], ENT_QUOTES, 'UTF-8') ?>">Vinculada</span>
                    <?php else: ?>
                      <span class="text-muted">Sem cobrança</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </form>
  <?php endif; ?>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('formManutencaoParcelas');
  const button = document.getElementById('btnExcluirParcelas');
  if (!form || !button) return;

  const update = function () {
    const selected = form.querySelectorAll('.js-parcela:checked').length;
    button.disabled = selected === 0;
  };

  form.addEventListener('change', update);
  form.addEventListener('submit', function (event) {
    const selected = form.querySelectorAll('.js-parcela:checked').length;
    if (selected === 0 || !window.confirm('Cancelar as ' + selected + ' parcela(s) selecionada(s) no Asaas e no ERP?')) {
      event.preventDefault();
    }
  });
});
</script>
