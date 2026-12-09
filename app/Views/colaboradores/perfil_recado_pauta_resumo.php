<?php
$imagem = $pauta['imagem'] ?? null;
$pautaId = (string) ($pauta['id'] ?? '');
?>
<div class="recado-pauta-resumo" data-pauta-id="<?= esc($pautaId, 'attr'); ?>">
	<?php if (!empty($imagem)): ?>
		<img src="<?= esc($imagem); ?>" alt="" class="img-fluid rounded mb-2" style="max-height: 10rem; width: 100%; object-fit: cover;">
	<?php endif; ?>
	<p class="fw-semibold mb-1"><?= esc($pauta['titulo'] ?? ''); ?></p>
	<p class="small text-muted mb-3"><?= nl2br(esc($texto_resumo)); ?></p>

	<?php
	$quemCurtiu = $quem_curtiu ?? [];
	$qtdeCurtidas = count($quemCurtiu);
	$rotuloCurtidas = $qtdeCurtidas === 1 ? '1 curtida' : $qtdeCurtidas . ' curtidas';
	?>
	<div class="mb-3">
		<?php if ($qtdeCurtidas === 0): ?>
			<p class="small text-muted mb-0">
				<i class="bi bi-heart text-muted" aria-hidden="true"></i>
				Nenhuma curtida ainda
			</p>
		<?php else: ?>
			<button type="button"
				class="btn btn-link btn-sm text-decoration-none p-0 recado-pauta-toggle-curtidas"
				aria-expanded="false">
				<i class="bi bi-heart-fill text-danger" aria-hidden="true"></i>
				<span class="fw-semibold"><?= esc($rotuloCurtidas); ?></span>
			</button>
			<div class="recado-pauta-lista-curtidas small mt-1" hidden>
				Curtido por
				<?php foreach ($quemCurtiu as $i => $curtidor): ?>
					<?= $i > 0 ? ', ' : ''; ?><span class="fw-semibold"><?= esc($curtidor['apelido'] ?? ''); ?></span>
				<?php endforeach; ?>.
			</div>
		<?php endif; ?>
	</div>

	<p class="small fw-semibold mb-2">Últimos comentários</p>
	<?php if (empty($comentarios)): ?>
		<p class="small text-muted mb-3">Nenhum comentário nesta pauta.</p>
	<?php else: ?>
		<ul class="list-unstyled mb-3">
			<?php foreach ($comentarios as $c): ?>
				<li class="mb-2 pb-2 border-bottom">
					<div class="d-flex gap-2">
						<img src="<?= esc(avatar_url($c['avatar'] ?? null), 'attr'); ?>"
							alt="" class="rounded-circle" width="28" height="28">
						<div>
							<p class="mb-0 small">
								<span class="fw-semibold"><?= esc($c['apelido'] ?? ''); ?></span>
								<span class="text-muted">· <?= esc(tempo_relativo($c['criado'] ?? '')); ?></span>
							</p>
							<p class="mb-0 small"><?= nl2br(esc($c['comentario'] ?? '')); ?></p>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="recado-pauta-comentario-form">
		<label class="form-label small mb-1">Seu comentário</label>
		<textarea class="form-control form-control-sm recado-pauta-comentario-texto"
			rows="3"
			placeholder="Escreva um comentário nesta pauta"></textarea>
		<div class="d-flex justify-content-end mt-2">
			<button type="button" class="btn btn-primary btn-sm recado-pauta-enviar-comentario">
				Enviar comentário
			</button>
		</div>
	</div>
</div>
