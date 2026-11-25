<?php
$itemId = (int) ($itemId ?? 0);
?>
<section class="container py-5">
  <div class="bg-white border rounded-3 shadow-sm p-5 text-center">
    <h4 class="mb-2"><i class="bi bi-exclamation-triangle me-2"></i>Item não encontrado</h4>
    <p class="text-muted mb-4">
      <?= $itemId > 0 ? 'O item #' . $itemId . ' não existe em carousel_item.' : 'Nenhum item foi informado para edição.' ?>
    </p>
    <a href="/admin/config/carousel" class="btn btn-primary">
      <i class="bi bi-arrow-left me-1"></i>Voltar ao carrossel
    </a>
  </div>
</section>
