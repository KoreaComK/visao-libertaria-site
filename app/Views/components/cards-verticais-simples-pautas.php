<?php
use CodeIgniter\I18n\Time;

$indiceLista = (int) ($dados['_list_index'] ?? 99);
$loadingImg = $indiceLista < 4 ? 'eager' : 'lazy';
$fetchPriority = $indiceLista === 0 ? 'high' : null;
?>
<div class="card col-lg-3 mb-4 shadow-0 p-1">
	<img src="<?= esc(url_imagem_pauta($dados['id'] ?? ''), 'attr'); ?>"
		alt="<?= esc((string) ($dados['titulo'] ?? ''), 'attr'); ?>"
		class="card-img-top rounded-6 object-fit-cover"
		width="480" height="208"
		decoding="async"
		loading="<?= esc($loadingImg, 'attr'); ?>"
		<?php if ($fetchPriority !== null): ?>fetchpriority="<?= esc($fetchPriority, 'attr'); ?>"<?php endif; ?>>
	<div class="card-body p-2">
		<h5 class="card-title fw-bold">
			<?php if ($dados['pauta_antiga'] == 'S'): ?>
				<i class="bi bi-exclamation-circle-fill text-danger" style="font-size: 18px;"></i>
			<?php endif; ?>
			<?= esc($dados['titulo']); ?>
		</h5>
		<div>
			<small>
				<ul class="nav align-items-center flex-wrap gap-2 mb-2">
					<li class="nav-item text-muted">
						<span>Sugerido por <a
								href="<?= site_url('site/colaborador/'); ?><?= rawurlencode((string) $dados['apelido']); ?>"
								class="text-muted btn-link"><?= esc($dados['apelido']); ?></a></span>
					</li>
					<li class="nav-item text-muted">
						<?= app_time($dados['criado'])->toLocalizedString('dd MMM yyyy'); ?>
					</li>
				</ul>
			</small>
			<p class="card-text"><?= esc($dados['texto']); ?></p>
			<div class="d-flex flex-wrap align-items-stretch gap-1 mb-1">
				<?php if (isset($_SESSION['colaboradores']['id'])):
					$nCurtidas = (int) ($dados['qtde_curtidas'] ?? 0);
					$curtido = ! empty($dados['curtido_por_mim']);
					$ehAutorPauta = (int) ($dados['colaboradores_id'] ?? 0) === (int) $_SESSION['colaboradores']['id'];
					if ($ehAutorPauta) {
						$curtidaTooltip = 'Você não pode curtir a sua própria notícia';
					} else {
						$curtidaTooltip = $curtido ? 'Descurtir' : 'Curtir';
					}
					$nComentarios = (int) ($dados['qtde_comentarios'] ?? 0);
					$comentariosAria = $nComentarios === 1
						? 'Comentários, 1 comentário'
						: 'Comentários, ' . $nComentarios . ' comentários';
					?>
					<span class="d-inline-flex vl-curtida-wrap" data-bs-toggle="tooltip" data-bs-placement="top"
						title="<?= esc($curtidaTooltip, 'attr'); ?>">
						<button type="button"
							class="btn btn-outline-primary btn-sm d-inline-flex align-items-center vl-btn-curtir"
							data-pautas-id="<?= esc($dados['id'], 'attr'); ?>"
							aria-pressed="<?= $curtido ? 'true' : 'false'; ?>"
							aria-label="<?= esc($curtidaTooltip . ', ' . $nCurtidas . ($nCurtidas === 1 ? ' curtida' : ' curtidas'), 'attr'); ?>"
							<?= $ehAutorPauta ? 'disabled' : ''; ?>><i
								class="bi <?= $curtido ? 'bi-heart-fill' : 'bi-heart'; ?> fs-4 lh-1"></i><span
								class="ms-1 lh-1 vl-curtidas-qtde"><?= $nCurtidas; ?></span></button>
					</span>
					<span class="d-inline-flex" data-bs-toggle="tooltip" data-bs-placement="top" title="Comentários">
						<a href="" data-bs-titulo="<?= esc($dados['titulo'], 'attr'); ?>" data-bs-texto="<?= esc($dados['texto'], 'attr'); ?>"
							data-bs-pautas-id="<?= esc($dados['id'], 'attr'); ?>" data-bs-imagem="<?= esc(url_imagem_pauta($dados['id'] ?? ''), 'attr'); ?>"
							class="btn btn-outline-info btn-sm d-inline-flex align-items-center" data-bs-toggle="modal"
							data-bs-target="#modalComentariosPauta"
							aria-label="<?= esc($comentariosAria, 'attr'); ?>"><i class="bi bi-chat-dots fs-4 lh-1"></i><span
								class="ms-1 lh-1"><?= $nComentarios; ?></span></a>
					</span>
					<a href="<?= site_url('colaboradores/artigos/cadastrar?pauta=' . $dados['id']); ?>"
						class="btn btn-outline-primary btn-sm d-inline-flex align-items-center"
						data-bs-toggle="tooltip" data-bs-placement="top" title="Escrever artigo"
						aria-label="Escrever artigo"><i class="bi bi-pencil-square fs-4 lh-1"></i></a>
				<?php endif; ?>
				<?php if (isset($_SESSION['colaboradores']['id']) && (int) ($dados['colaboradores_id'] ?? 0) === (int) $_SESSION['colaboradores']['id']): ?>
					<a href="<?= site_url('colaboradores/pautas/cadastrar/' . $dados['id']); ?>"
						data-bs-pautas-id="<?= esc($dados['id'], 'attr'); ?>" data-bs-toggle="modal" data-bs-target="#modalSugerirPauta"
						data-bs-titulo-modal="Alterar a pauta"
						class="btn btn-warning btn-sm d-inline-flex align-items-center">Editar</a>
				<?php endif; ?>
				<a href="<?= esc($dados['link'], 'attr'); ?>" target="_blank" rel="noopener noreferrer"
					class="btn btn-outline-success btn-sm d-inline-flex align-items-center"
					data-bs-toggle="tooltip" data-bs-placement="top" title="Ler Notícia"
					aria-label="Ler Notícia"><i class="bi bi-newspaper fs-4 lh-1"></i></a>
			</div>
		</div>
	</div>
</div>
