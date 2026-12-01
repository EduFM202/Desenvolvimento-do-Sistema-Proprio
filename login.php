<?php
session_start();

// redireciona se ja estiver logado
if (isset($_SESSION['usuario'])) {
  header('Location: index.php');
  exit();
}

include('conexao.php');

$mensagem      = '';
$tipo_mensagem = '';

// processa o formulario de login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $usuario = $_POST['usuario'] ?? '';
  $senha   = $_POST['senha']   ?? '';

  if (empty($usuario) || empty($senha)) {
    $mensagem      = "Preencha todos os campos.";
    $tipo_mensagem = "error";
  } else {
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      $user = $result->fetch_assoc();

      if (password_verify($senha, $user['senha'])) {
        $_SESSION['usuario']    = $usuario;
        $_SESSION['usuario_id'] = $user['id'];
        header('Location: index.php');
        exit();
      } else {
        $mensagem      = "Senha incorreta.";
        $tipo_mensagem = "error";
      }
    } else {
      $mensagem      = "Usuário não encontrado.";
      $tipo_mensagem = "error";
    }
    $stmt->close();
  }
}
?>

<!doctype html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — AniWorld</title>
  <link rel="shortcut icon" href="assets/favicon.ico" type="image/x-icon" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Titillium+Web:wght@900&display=swap"
    rel="stylesheet" />

  <link rel="stylesheet" href="css/global.css" />
  <link rel="stylesheet" href="css/pages/login.css" />
</head>

<body class="login-page">
  <div class="login-card">
    <div class="login-header">
      <h1>Ani<span>World</span></h1>
      <p>Entre com suas credenciais</p>
    </div>

    <?php if ($mensagem): ?>
      <div class="<?php echo $tipo_mensagem === 'error' ? 'msg-erro' : 'msg-sucesso'; ?>">
        <?php echo $tipo_mensagem === 'error' ? '⚠️' : '✅'; ?>
        <?php echo $mensagem; ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
      <div class="msg-sucesso">✅ Você saiu do sistema.</div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="form-group">
        <label for="usuario">Usuário</label>
        <input
          type="text"
          id="usuario"
          name="usuario"
          value="<?php echo htmlspecialchars($_POST['usuario'] ?? ''); ?>"
          required
          autocomplete="username"
          placeholder="Username" />
      </div>

      <div class="form-group">
        <label for="senha">Senha</label>
        <input
          type="password"
          id="senha"
          name="senha"
          required
          autocomplete="current-password"
          placeholder="Senha" />
      </div>

      <button type="submit" class="btn-primary">Entrar</button>
    </form>

    <div class="login-hint">
      <strong>Credenciais de teste:</strong><br />
      Usuário: <code>aniWorld</code> &nbsp;·&nbsp; Senha: <code>202</code>
    </div>
  </div>
</body>

</html>