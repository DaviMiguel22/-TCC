<?php
$pets = [
    ['nome' => 'Pablo', 'status' => 'Disponivel', 'imagem' => 'https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=300', 'porte' => 'Pequeno', 'idade' => '2 anos', 'sexo' => 'Macho', 'obs' => 'Muito brincalhão.'],
    ['nome' => 'Nina', 'status' => 'Disponivel', 'imagem' => 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=300', 'porte' => 'Médio', 'idade' => '1 ano', 'sexo' => 'Fêmea', 'obs' => 'Dócil e vacinada.'],
    ['nome' => 'Roberto', 'status' => 'Disponivel', 'imagem' => 'https://images.unsplash.com/photo-1517849845537-4d257902454a?w=300', 'porte' => 'Pequeno', 'idade' => '3 anos', 'sexo' => 'Macho', 'obs' => 'Ideal para apartamentos.'],
    ['nome' => 'Mel', 'status' => 'indisponivel', 'imagem' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?w=300', 'porte' => 'Grande', 'idade' => '4 anos', 'sexo' => 'Fêmea', 'obs' => 'Já adotada!'],
    ['nome' => 'Bella', 'status' => 'indisponivel', 'imagem' => 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=300', 'porte' => 'Grande', 'idade' => '2 anos', 'sexo' => 'Fêmea', 'obs' => 'Adoção em andamento.'],
    ['nome' => 'Luna', 'status' => 'Disponivel', 'imagem' => 'https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=300', 'porte' => 'Médio', 'idade' => '6 meses', 'sexo' => 'Fêmea', 'obs' => 'Filhote enérgica.'],
    ['nome' => 'Luke', 'status' => 'indisponivel', 'imagem' => 'https://images.unsplash.com/photo-1561037404-61cd46aa615b?w=300', 'porte' => 'Médio', 'idade' => '5 anos', 'sexo' => 'Macho', 'obs' => 'Lar definitivo.'],
    ['nome' => 'Bob', 'status' => 'indisponivel', 'imagem' => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300', 'porte' => 'Pequeno', 'idade' => '2 anos', 'sexo' => 'Macho', 'obs' => 'Indisponível.']
];

$busca = mb_strtolower(trim($_GET['busca'] ?? ''));
$petsFiltrados = array_filter($pets, function($p) use ($busca) {
    return !$busca || str_contains(mb_strtolower(implode(' ', $p)), $busca);
});
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apoio Pet</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f4f9; display: flex; justify-content: center; padding: 30px 15px; }
        .app { width: 100%; max-width: 800px; background: #fff; border-radius: 20px; padding: 30px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .logo { width: 160px; height: 160px; border-radius: 50%; object-fit: cover; margin-bottom: 20px; }
        .search-box { background: #f1ebf5; border-radius: 25px; padding: 5px 15px; display: flex; align-items: center; margin-bottom: 25px; }
        .search-box input { border: none; background: transparent; width: 100%; padding: 10px; font-size: 16px; outline: none; }
        .btn-lupa { background: none; border: none; font-size: 18px; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .card { display: flex; align-items: center; gap: 10px; padding: 10px; background: #fafafa; border: 1px solid #eee; border-radius: 10px; cursor: pointer; text-align: left; }
        .card img { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; }
        .Disponivel { color: #2ecc71; font-weight: bold; font-size: 13px; }
        .indisponivel { color: #e74c3c; font-weight: bold; font-size: 13px; }
        .btn-home { display: block; background: #b8622c; color: #fff; padding: 12px; border-radius: 10px; text-decoration: none; font-weight: bold; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: #fff; padding: 20px; border-radius: 15px; max-width: 350px; width: 90%; text-align: left; position: relative; }
        .modal-content img { width: 90px; height: 90px; border-radius: 50%; display: block; margin: 0 auto 10px; object-fit: cover; }
        .close { position: absolute; right: 15px; top: 10px; font-size: 22px; cursor: pointer; }
    </style>
</head>
<body>

<div class="app">
    <img src="apoiopet.png" alt="Apoio Pet" class="logo">
    <form class="search-box" method="GET">
        <span>☰</span>
        <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Características do pet...">
        <button type="submit" class="btn-lupa">🔍</button>
    </form>

    <div class="grid">
        <?php foreach ($petsFiltrados as $p): ?>
            <div class="card" onclick='verModal(<?= json_encode($p) ?>)'>
                <img src="<?= $p['imagem'] ?>">
                <div>
                    <strong><?= $p['nome'] ?></strong><br>
                    <span class="<?= $p['status'] ?>"><?= $p['status'] ?></span>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$petsFiltrados): ?><p style="grid-column: 1/-1;">Nenhum animal encontrado.</p><?php endif; ?>
    </div>

    <a href="?" class="btn-home">Página inicial</a>
</div>

<div id="modal" class="modal" onclick="if(event.target===this) fecharModal()">
    <div class="modal-content">
        <span class="close" onclick="fecharModal()">&times;</span>
        <img id="mImg">
        <h3 id="mNome" style="text-align:center; margin-bottom:10px;"></h3>
        <p><strong>Status:</strong> <span id="mStatus"></span></p>
        <p><strong>Porte:</strong> <span id="mPorte"></span></p>
        <p><strong>Idade:</strong> <span id="mIdade"></span></p>
        <p><strong>Sexo:</strong> <span id="mSexo"></span></p>
        <p><strong>Obs:</strong> <span id="mObs"></span></p>
    </div>
</div>

<script>
    function verModal(p) {
        mImg.src = p.imagem; mNome.innerText = p.nome; mStatus.innerText = p.status;
        mPorte.innerText = p.porte; mIdade.innerText = p.idade; mSexo.innerText = p.sexo; mObs.innerText = p.obs;
        modal.style.display = 'flex';
    }
    function fecharModal() { modal.style.display = 'none'; }
</script>
</body>
</html>