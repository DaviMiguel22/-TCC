<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apoio Pet - Home</title>

    <link rel="stylesheet" href="../data/css/style.css">

    <style>
        body{
            display:block;
            background:#f4f7f6;
            padding:0;
        }

        header{
            background:#2ecc71;
            color:white;
            padding:20px 40px;

            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        nav a{
            color:white;
            text-decoration:none;
            margin-left:20px;
            font-weight:bold;
        }

        .hero{
            max-width:1200px;
            margin:50px auto;
            text-align:center;
            padding:20px;
        }

        .hero h1{
            font-size:42px;
            color:#2c3e50;
            margin-bottom:15px;
        }

        .hero p{
            color:#666;
            font-size:18px;
            margin-bottom:40px;
        }

        .cards{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
            gap:20px;
        }

        .card{
            background:white;
            border-radius:12px;
            padding:25px;
            box-shadow:0 5px 15px rgba(0,0,0,.1);
        }

        .card h2{
            color:#2ecc71;
            margin-bottom:15px;
        }

        .btn{
            display:inline-block;
            margin-top:20px;
            background:#2ecc71;
            color:white;
            padding:12px 25px;
            border-radius:6px;
            text-decoration:none;
            font-weight:bold;
        }

        .btn:hover{
            background:#27ae60;
        }

        footer{
            margin-top:60px;
            text-align:center;
            padding:20px;
            color:#666;
        }
    </style>

</head>
<body>

<header>

    <h2>🐾 Apoio Pet</h2>

    <nav>
        <a href="#">Início</a>
        <a href="#">Pets</a>
        <a href="#">Adoção</a>
        <a href="#">Doações</a>
        <a href="../index.php">Sair</a>
    </nav>

</header>

<section class="hero">

    <h1>Bem-vindo ao Apoio Pet</h1>

    <p>
        Conectando pessoas que desejam cuidar, adotar e proteger animais.
    </p>

    <div class="cards">

        <div class="card">
            <h2>🐶 Adotar um Pet</h2>

            <p>
                Veja animais disponíveis para adoção e encontre um novo amigo.
            </p>

            <a href="#" class="btn">Ver Pets</a>

        </div>

        <div class="card">

            <h2>❤️ Fazer Doação</h2>

            <p>
                Ajude ONGs e protetores independentes com alimentos,
                medicamentos e recursos.
            </p>

            <a href="#" class="btn">Doar</a>

        </div>

        <div class="card">

            <h2>🤝 Ser Voluntário</h2>

            <p>
                Participe de ações e eventos para ajudar animais em situação de risco.
            </p>

            <a href="#" class="btn">Participar</a>

        </div>

    </div>

</section>

<footer>

    © 2026 Apoio Pet - Todos os direitos reservados.

</footer>

</body>
</html>