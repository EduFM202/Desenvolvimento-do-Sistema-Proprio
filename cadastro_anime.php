<?php
require_once 'valida_sessao.php';
require_once 'conexao.php';
require_once 'upload_imagem.php';

$mensagem = '';
$erro     = '';
$anime_edicao = null;

// captura filtro de estudio vindo da tela de estudios e retorno da biblioteca
$estudio_selecionado = isset($_GET['estudio_id']) ? (int) $_GET['estudio_id'] : 0;
$retorno_listagem    = $_GET['retorno'] ?? ($_POST['retorno'] ?? '');

// exclusao de anime
if (isset($_GET['excluir'])) {
  $id_excluir = (int) $_GET['excluir'];

  $stmt_img = $conn->prepare("SELECT imagem_capa FROM animes WHERE id = ?");
  $stmt_img->bind_param("i", $id_excluir);
  $stmt_img->execute();
  $res_img = $stmt_img->get_result()->fetch_assoc();
  $stmt_img->close();

  $stmt_del = $conn->prepare("DELETE FROM animes WHERE id = ?");
  $stmt_del->bind_param("i", $id_excluir);

  if ($stmt_del->execute()) {
    // remove imagem da capa do servidor
    if (!empty($res_img['imagem_capa']) && file_exists($res_img['imagem_capa'])) {
      unlink($res_img['imagem_capa']);
    }
    $mensagem = 'Anime excluído com sucesso!';
  } else {
    $erro = 'Erro ao excluir anime.';
  }
  $stmt_del->close();
}

// cadastro ou atualizacao de anime
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id             = (int) ($_POST['id'] ?? 0);
  $estudio_id     = (int) ($_POST['estudio_id'] ?? 0);
  $titulo         = trim($_POST['titulo'] ?? '');
  $ano_lancamento = ($_POST['ano_lancamento'] !== '') ? (int) $_POST['ano_lancamento'] : null;
  $genero         = trim($_POST['genero'] ?? '');
  $youtube_link   = trim($_POST['youtube_link'] ?? '');
  $sinopse        = trim($_POST['sinopse'] ?? '');

  // valida link de video do youtube com regex
  $regex_youtube = '/^(https?:\/\/)?(www\.|m\.)?(youtube\.com\/(watch\?v=|shorts\/|embed\/)|youtu\.be\/)[a-zA-Z0-9_-]{11}([&?].*)?$/';

  if ($estudio_id <= 0 || $titulo === '' || $genero === '' || $youtube_link === '') {
    $erro = 'Preencha todos os campos obrigatórios.';
  } elseif (!preg_match($regex_youtube, $youtube_link)) {
    $erro = 'Link do YouTube inválido. Informe a URL de um vídeo (não de canal ou playlist).';
  } else {
    $upload = salvar_imagem($_FILES['imagem_capa'] ?? null, 'anime');

    if ($upload['erro'] !== null) {
      $erro = $upload['erro'];
    } else {
      $nova_capa = $upload['caminho'];

      if ($id > 0) {
        $stmt_atual = $conn->prepare("SELECT imagem_capa FROM animes WHERE id = ?");
        $stmt_atual->bind_param("i", $id);
        $stmt_atual->execute();
        $capa_antiga = $stmt_atual->get_result()->fetch_assoc()['imagem_capa'] ?? null;
        $stmt_atual->close();

        $capa_final = $nova_capa ?? $capa_antiga;

        $stmt = $conn->prepare("UPDATE animes SET estudio_id = ?, titulo = ?, ano_lancamento = ?, genero = ?, youtube_link = ?, sinopse = ?, imagem_capa = ? WHERE id = ?");
        $stmt->bind_param("isissssi", $estudio_id, $titulo, $ano_lancamento, $genero, $youtube_link, $sinopse, $capa_final, $id);

        if ($stmt->execute()) {
          if ($nova_capa !== null && !empty($capa_antiga) && file_exists($capa_antiga)) {
            unlink($capa_antiga);
          }
          $stmt->close();

          // volta para a biblioteca mantendo os filtros ativos
          if ($retorno_listagem !== '') {
            header('Location: listagem_animes.php?' . $retorno_listagem);
            exit();
          }

          $mensagem = 'Anime atualizado com sucesso!';
        } else {
          $erro = 'Erro ao atualizar anime.';
          $stmt->close();
        }
      } else {
        $stmt = $conn->prepare("INSERT INTO animes (estudio_id, titulo, ano_lancamento, genero, youtube_link, sinopse, imagem_capa) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isissss", $estudio_id, $titulo, $ano_lancamento, $genero, $youtube_link, $sinopse, $nova_capa);

        if ($stmt->execute()) {
          $mensagem = 'Anime cadastrado com sucesso!';
        } else {
          $erro = 'Erro ao cadastrar anime.';
        }
        $stmt->close();
      }
    }
  }
}

// carrega dados do anime para edicao
if (isset($_GET['editar'])) {
  $id_editar = (int) $_GET['editar'];
  $stmt_ed = $conn->prepare("SELECT * FROM animes WHERE id = ?");
  $stmt_ed->bind_param("i", $id_editar);
  $stmt_ed->execute();
  $anime_edicao = $stmt_ed->get_result()->fetch_assoc();
  $stmt_ed->close();

  if ($anime_edicao && $estudio_selecionado === 0) {
    $estudio_selecionado = (int) $anime_edicao['estudio_id'];
  }
}

$estudios = $conn->query("SELECT id, nome FROM estudios ORDER BY nome ASC");

// lista animes filtrando pelo estudio caso tenha sido escolhido
if ($estudio_selecionado > 0) {
  $stmt_list = $conn->prepare("SELECT * FROM animes WHERE estudio_id = ? ORDER BY titulo ASC");
  $stmt_list->bind_param("i", $estudio_selecionado);
  $stmt_list->execute();
  $animes = $stmt_list->get_result();
} else {
  $animes = $conn->query("SELECT * FROM animes ORDER BY titulo ASC");
}

$estudio_form = $anime_edicao['estudio_id'] ?? $estudio_selecionado;
$param_estudio = $estudio_selecionado > 0 ? '&estudio_id=' . $estudio_selecionado : '';
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $anime_edicao ? 'Editar Anime' : 'Novo Anime' ?> — AniWorld</title>
  <link rel="shortcut icon" href="assets/favicon.ico" type="image/x-icon" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;900&display=swap"
    rel="stylesheet" />

  <link rel="stylesheet" href="css/global.css" />
  <link rel="stylesheet" href="css/pages/cadastro_anime.css" />
</head>

<body>
  <div class="container">
    <div class="page-header-bar">
      <h2>🎬 <?= $anime_edicao ? 'Editar Anime' : 'Novo Anime' ?></h2>
      <div class="header-actions">
        <?php if ($retorno_listagem !== ''): ?>
          <a href="listagem_animes.php?<?= htmlspecialchars($retorno_listagem) ?>" class="btn-back">⬅ Voltar à Biblioteca</a>
        <?php endif; ?>
        <a href="index.php" class="btn-back">⬅ Voltar ao Menu</a>
      </div>
    </div>

    <?php if ($mensagem !== ''): ?>
      <div class="msg-sucesso"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <?php if ($erro !== ''): ?>
      <div class="msg-erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form
      method="post"
      action="cadastro_anime.php<?= $estudio_selecionado > 0 ? '?estudio_id=' . $estudio_selecionado : '' ?>"
      enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $anime_edicao['id'] ?? '' ?>" />
      <input type="hidden" name="retorno" value="<?= htmlspecialchars($retorno_listagem) ?>" />

      <div class="form-grid">
        <div class="form-group">
          <label for="estudio_id">Estúdio <span>*</span></label>
          <select name="estudio_id" id="estudio_id" required>
            <option value="">Selecione um estúdio</option>
            <?php while ($est = $estudios->fetch_assoc()): ?>
              <option
                value="<?= $est['id'] ?>"
                <?= ($estudio_form == $est['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($est['nome']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="titulo">Título <span>*</span></label>
          <input
            type="text"
            id="titulo"
            name="titulo"
            required
            placeholder="Ex: Solo Leveling, One Piece…"
            value="<?= htmlspecialchars($anime_edicao['titulo'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="ano_lancamento">Ano de Lançamento</label>
          <input
            type="number"
            id="ano_lancamento"
            name="ano_lancamento"
            min="1950"
            max="2030"
            placeholder="Ex: 2024 (opcional)"
            value="<?= htmlspecialchars($anime_edicao['ano_lancamento'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="genero">Gênero <span>*</span></label>
          <input
            type="text"
            id="genero"
            name="genero"
            required
            placeholder="Ex: Shounen, Fantasia, Romance…"
            value="<?= htmlspecialchars($anime_edicao['genero'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="youtube_link">Link do YouTube <span>*</span></label>
          <input
            type="url"
            id="youtube_link"
            name="youtube_link"
            required
            placeholder="https://www.youtube.com/watch?v=…"
            value="<?= htmlspecialchars($anime_edicao['youtube_link'] ?? '') ?>" />
          <small>Cole a URL do trailer ou abertura (não do canal ou playlist).</small>
        </div>

        <div class="form-group">
          <label for="imagem_capa">Capa do Anime</label>
          <input
            type="file"
            id="imagem_capa"
            name="imagem_capa"
            accept="image/jpeg,image/png" />
          <small>JPG ou PNG · Máximo 5 MB</small>
        </div>

        <div class="form-group full">
          <label for="sinopse">Sinopse</label>
          <textarea
            id="sinopse"
            name="sinopse"
            placeholder="Escreva a sinopse aqui (opcional)…"><?= htmlspecialchars($anime_edicao['sinopse'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary">
          <?= $anime_edicao ? '💾 Salvar Alterações' : '➕ Cadastrar' ?>
        </button>
        <?php if ($anime_edicao): ?>
          <a href="cadastro_anime.php<?= $estudio_selecionado > 0 ? '?estudio_id=' . $estudio_selecionado : '' ?>" class="btn-back">✖ Cancelar</a>
        <?php endif; ?>
      </div>
    </form>

    <h3>
      🎬 Animes Cadastrados
      <?php if ($estudio_selecionado > 0): ?>
        <a href="cadastro_anime.php" class="btn-back" style="margin-left: 10px; font-size: 0.8rem;">Mostrar todos</a>
      <?php endif; ?>
    </h3>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th class="col-capa">Capa</th>
            <th>Título</th>
            <th>Ano</th>
            <th class="col-youtube">YouTube</th>
            <th class="col-acoes">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($animes->num_rows > 0): ?>
            <?php while ($anime = $animes->fetch_assoc()): ?>
              <tr>
                <td>
                  <?php if (!empty($anime['imagem_capa']) && file_exists($anime['imagem_capa'])): ?>
                    <img
                      src="<?= htmlspecialchars($anime['imagem_capa']) ?>"
                      alt="<?= htmlspecialchars($anime['titulo']) ?>"
                      class="table-thumbnail" />
                  <?php else: ?>
                    <div class="no-image">Sem<br />capa</div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($anime['titulo']) ?></td>
                <td><?= $anime['ano_lancamento'] ? htmlspecialchars($anime['ano_lancamento']) : '—' ?></td>
                <td>
                  <a
                    href="<?= htmlspecialchars($anime['youtube_link']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-youtube">▶ Assistir</a>
                </td>
                <td>
                  <div class="action-buttons">
                    <a href="cadastro_anime.php?editar=<?= $anime['id'] . $param_estudio ?>" class="btn-edit">✏️ Editar</a>
                    <a
                      href="cadastro_anime.php?excluir=<?= $anime['id'] . $param_estudio ?>"
                      class="btn-delete"
                      onclick="return confirm('Tem certeza que deseja excluir este anime?');">🗑️</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5">Nenhum anime cadastrado.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>