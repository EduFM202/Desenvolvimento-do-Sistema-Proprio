<?php
require_once 'valida_sessao.php';
require_once 'conexao.php';
require_once 'upload_imagem.php';

$mensagem = '';
$erro     = '';
$estudio_edicao = null;

// exclusao de estudio
if (isset($_GET['excluir'])) {
  $id_excluir = (int) $_GET['excluir'];

  // bloqueia exclusao se houver animes vinculados
  $stmt_check = $conn->prepare("SELECT COUNT(*) AS total FROM animes WHERE estudio_id = ?");
  $stmt_check->bind_param("i", $id_excluir);
  $stmt_check->execute();
  $total_animes = $stmt_check->get_result()->fetch_assoc()['total'];
  $stmt_check->close();

  if ($total_animes > 0) {
    $erro = 'Não é possível excluir este estúdio pois existem animes cadastrados nele.';
  } else {
    $stmt_img = $conn->prepare("SELECT imagem FROM estudios WHERE id = ?");
    $stmt_img->bind_param("i", $id_excluir);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    $stmt_img->close();

    $stmt_del = $conn->prepare("DELETE FROM estudios WHERE id = ?");
    $stmt_del->bind_param("i", $id_excluir);

    if ($stmt_del->execute()) {
      if (!empty($res_img['imagem']) && file_exists($res_img['imagem'])) {
        unlink($res_img['imagem']);
      }
      $mensagem = 'Estúdio excluído com sucesso!';
    } else {
      $erro = 'Erro ao excluir estúdio.';
    }
    $stmt_del->close();
  }
}

// cadastro ou atualizacao de estudio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id          = (int) ($_POST['id'] ?? 0);
  $nome        = trim($_POST['nome'] ?? '');
  $genero      = trim($_POST['genero'] ?? '');
  $ano_criacao = ($_POST['ano_criacao'] !== '') ? (int) $_POST['ano_criacao'] : null;

  if ($nome === '' || $genero === '') {
    $erro = 'Preencha os campos obrigatórios.';
  } else {
    // verifica se ja existe estudio com o mesmo nome
    $stmt_dup = $conn->prepare("SELECT id FROM estudios WHERE nome = ? AND id != ?");
    $stmt_dup->bind_param("si", $nome, $id);
    $stmt_dup->execute();
    $duplicado = $stmt_dup->get_result()->num_rows > 0;
    $stmt_dup->close();

    if ($duplicado) {
      $erro = 'Já existe um estúdio cadastrado com esse nome.';
    } else {
      $upload = salvar_imagem($_FILES['imagem'] ?? null, 'estudio');

      if ($upload['erro'] !== null) {
        $erro = $upload['erro'];
      } else {
        $nova_imagem = $upload['caminho'];

        if ($id > 0) {
          // busca imagem atual para manter ou remover caso seja substituida
          $stmt_atual = $conn->prepare("SELECT imagem FROM estudios WHERE id = ?");
          $stmt_atual->bind_param("i", $id);
          $stmt_atual->execute();
          $imagem_antiga = $stmt_atual->get_result()->fetch_assoc()['imagem'] ?? null;
          $stmt_atual->close();

          $imagem_final = $nova_imagem ?? $imagem_antiga;

          $stmt = $conn->prepare("UPDATE estudios SET nome = ?, genero = ?, ano_criacao = ?, imagem = ? WHERE id = ?");
          $stmt->bind_param("ssisi", $nome, $genero, $ano_criacao, $imagem_final, $id);

          if ($stmt->execute()) {
            if ($nova_imagem !== null && !empty($imagem_antiga) && file_exists($imagem_antiga)) {
              unlink($imagem_antiga);
            }
            $mensagem = 'Estúdio atualizado com sucesso!';
          } else {
            $erro = 'Erro ao atualizar estúdio.';
          }
          $stmt->close();
        } else {
          $stmt = $conn->prepare("INSERT INTO estudios (nome, genero, ano_criacao, imagem) VALUES (?, ?, ?, ?)");
          $stmt->bind_param("ssis", $nome, $genero, $ano_criacao, $nova_imagem);

          if ($stmt->execute()) {
            $mensagem = 'Estúdio cadastrado com sucesso!';
          } else {
            $erro = 'Erro ao cadastrar estúdio.';
          }
          $stmt->close();
        }
      }
    }
  }
}

// carrega dados do estudio quando clicar em editar
if (isset($_GET['editar'])) {
  $id_editar = (int) $_GET['editar'];
  $stmt_ed = $conn->prepare("SELECT * FROM estudios WHERE id = ?");
  $stmt_ed->bind_param("i", $id_editar);
  $stmt_ed->execute();
  $estudio_edicao = $stmt_ed->get_result()->fetch_assoc();
  $stmt_ed->close();
}

$estudios = $conn->query("SELECT * FROM estudios ORDER BY nome ASC");
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $estudio_edicao ? 'Editar Estúdio' : 'Novo Estúdio' ?> — AniWorld</title>
  <link rel="shortcut icon" href="assets/favicon.ico" type="image/x-icon" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;900&display=swap"
    rel="stylesheet" />

  <link rel="stylesheet" href="css/global.css" />
  <link rel="stylesheet" href="css/pages/cadastro_estudio.css" />
</head>

<body>
  <div class="container">
    <div class="page-header-bar">
      <h2>🎬 <?= $estudio_edicao ? 'Editar Estúdio' : 'Novo Estúdio' ?></h2>
      <div class="header-actions">
        <a href="index.php" class="btn-back">⬅ Voltar ao Menu</a>
      </div>
    </div>

    <?php if ($mensagem !== ''): ?>
      <div class="msg-sucesso"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <?php if ($erro !== ''): ?>
      <div class="msg-erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="cadastro_estudio.php" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $estudio_edicao['id'] ?? '' ?>" />

      <div class="form-grid">
        <div class="form-group">
          <label for="nome">Nome do Estúdio <span>*</span></label>
          <input
            type="text"
            id="nome"
            name="nome"
            required
            placeholder="Ex: MAPPA, Studio Ghibli…"
            value="<?= htmlspecialchars($estudio_edicao['nome'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="genero">Gênero Principal <span>*</span></label>
          <input
            type="text"
            id="genero"
            name="genero"
            required
            placeholder="Ex: Ação, Fantasia, Shonen…"
            value="<?= htmlspecialchars($estudio_edicao['genero'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="ano_criacao">Ano de Criação</label>
          <input
            type="number"
            id="ano_criacao"
            name="ano_criacao"
            min="1900"
            max="2026"
            placeholder="Ex: 1985, 2011…"
            value="<?= htmlspecialchars($estudio_edicao['ano_criacao'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="imagem">Logo / Imagem do Estúdio</label>
          <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png" />
          <small>JPG ou PNG · Máximo 5 MB</small>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary">
          <?= $estudio_edicao ? '💾 Salvar Alterações' : '➕ Cadastrar' ?>
        </button>
        <?php if ($estudio_edicao): ?>
          <a href="cadastro_estudio.php" class="btn-back">✖ Cancelar</a>
        <?php endif; ?>
      </div>
    </form>

    <h3>📋 Estúdios Cadastrados</h3>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th class="col-foto">Imagem</th>
            <th>Nome</th>
            <th>Gênero</th>
            <th>Ano de Criação</th>
            <th class="col-acoes">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($estudios->num_rows > 0): ?>
            <?php while ($est = $estudios->fetch_assoc()): ?>
              <tr>
                <td>
                  <?php if (!empty($est['imagem']) && file_exists($est['imagem'])): ?>
                    <img
                      src="<?= htmlspecialchars($est['imagem']) ?>"
                      alt="<?= htmlspecialchars($est['nome']) ?>"
                      class="table-thumbnail" />
                  <?php else: ?>
                    <div class="no-image">Sem<br />foto</div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($est['nome']) ?></td>
                <td><?= htmlspecialchars($est['genero']) ?></td>
                <td><?= $est['ano_criacao'] ? htmlspecialchars($est['ano_criacao']) : '—' ?></td>
                <td>
                  <div class="action-buttons">
                    <a href="cadastro_estudio.php?editar=<?= $est['id'] ?>" class="btn-edit">✏️ Editar</a>
                    <a
                      href="cadastro_estudio.php?excluir=<?= $est['id'] ?>"
                      class="btn-delete"
                      onclick="return confirm('Tem certeza que deseja excluir este estúdio?');">🗑️</a>
                    <a href="cadastro_anime.php?estudio_id=<?= $est['id'] ?>" class="btn-anime">🎬 Animes</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5">Nenhum estúdio cadastrado.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>