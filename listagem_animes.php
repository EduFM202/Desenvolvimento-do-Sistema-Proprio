<?php
require_once 'valida_sessao.php';
require_once 'conexao.php';

$busca          = trim($_GET['busca'] ?? '');
$estudio_filtro = $_GET['estudio'] ?? '';
$genero_filtro  = $_GET['genero'] ?? '';

// monta query string para preservar os filtros ativos
$query_filtros = http_build_query([
  'busca'   => $busca,
  'estudio' => $estudio_filtro,
  'genero'  => $genero_filtro
]);

// exclusao direta preservando os filtros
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
    if (!empty($res_img['imagem_capa']) && file_exists($res_img['imagem_capa'])) {
      unlink($res_img['imagem_capa']);
    }
  }
  $stmt_del->close();

  header('Location: listagem_animes.php?' . $query_filtros);
  exit();
}

// monta consulta dinamica com prepared statements
$sql = "SELECT a.*, e.nome AS estudio_nome
        FROM animes a
        INNER JOIN estudios e ON a.estudio_id = e.id
        WHERE 1=1";

$tipos      = '';
$parametros = [];

if ($busca !== '') {
  $sql .= " AND (a.titulo LIKE ? OR e.nome LIKE ?)";
  $termo = '%' . $busca . '%';
  $tipos .= 'ss';
  $parametros[] = $termo;
  $parametros[] = $termo;
}

if ($estudio_filtro !== '') {
  $sql .= " AND a.estudio_id = ?";
  $tipos .= 'i';
  $parametros[] = (int) $estudio_filtro;
}

if ($genero_filtro !== '') {
  $sql .= " AND a.genero = ?";
  $tipos .= 's';
  $parametros[] = $genero_filtro;
}

$sql .= " ORDER BY a.titulo ASC";

$stmt = $conn->prepare($sql);
if (!empty($parametros)) {
  $stmt->bind_param($tipos, ...$parametros);
}
$stmt->execute();
$animes = $stmt->get_result();

// carrega opcoes dos selects de filtro
$estudios = $conn->query("SELECT id, nome FROM estudios ORDER BY nome ASC");
$generos  = $conn->query("SELECT DISTINCT genero FROM animes ORDER BY genero ASC");
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Biblioteca de Animes — AniWorld</title>
  <link rel="shortcut icon" href="assets/favicon.ico" type="image/x-icon" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;900&display=swap"
    rel="stylesheet" />

  <link rel="stylesheet" href="css/global.css" />
  <link rel="stylesheet" href="css/pages/listagem_animes.css" />
</head>

<body>
  <div class="container listagem-animes">
    <div class="page-header-bar">
      <h2>📚 Biblioteca de Animes</h2>
      <div class="header-actions">
        <a href="index.php" class="btn-back">⬅ Voltar ao Menu</a>
        <a href="cadastro_anime.php" class="btn-primary">➕ Novo Anime</a>
      </div>
    </div>

    <div class="filters">
      <form method="get" action="listagem_animes.php" class="filter-form">
        <div class="filter-group">
          <div class="filter-item">
            <label for="busca">Busca geral</label>
            <input
              type="text"
              name="busca"
              id="busca"
              placeholder="Título ou estúdio…"
              value="<?= htmlspecialchars($busca) ?>" />
          </div>

          <div class="filter-item">
            <label for="estudio">Estúdio</label>
            <select name="estudio" id="estudio">
              <option value="">Todos os estúdios</option>
              <?php while ($est = $estudios->fetch_assoc()): ?>
                <option
                  value="<?= $est['id'] ?>"
                  <?= ($estudio_filtro == $est['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($est['nome']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="filter-item">
            <label for="genero">Gênero</label>
            <select name="genero" id="genero">
              <option value="">Todos os gêneros</option>
              <?php while ($gen = $generos->fetch_assoc()): ?>
                <option
                  value="<?= htmlspecialchars($gen['genero']) ?>"
                  <?= ($genero_filtro === $gen['genero']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($gen['genero']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>

        <div class="filter-actions">
          <button type="submit" class="btn-primary">🔍 Filtrar</button>
          <a href="listagem_animes.php" class="btn-back">✖ Limpar</a>
        </div>
      </form>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th class="col-capa">Capa</th>
            <th>Título</th>
            <th>Estúdio</th>
            <th>Ano</th>
            <th>Gênero</th>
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
                <td><?= htmlspecialchars($anime['estudio_nome']) ?></td>
                <td><?= $anime['ano_lancamento'] ? htmlspecialchars($anime['ano_lancamento']) : '—' ?></td>
                <td><?= htmlspecialchars($anime['genero']) ?></td>
                <td>
                  <a
                    href="<?= htmlspecialchars($anime['youtube_link']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-youtube">▶ Assistir</a>
                </td>
                <td>
                  <div class="action-buttons">
                    <a
                      href="cadastro_anime.php?editar=<?= $anime['id'] ?>&retorno=<?= urlencode($query_filtros) ?>"
                      class="btn-edit">✏️ Editar</a>
                    <a
                      href="listagem_animes.php?excluir=<?= $anime['id'] ?>&<?= htmlspecialchars($query_filtros) ?>"
                      class="btn-delete"
                      onclick="return confirm('Tem certeza que deseja excluir este anime?');">🗑️</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7">Nenhum anime encontrado com os filtros informados.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>