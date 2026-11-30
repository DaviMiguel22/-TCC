<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function buscarPorEmail($email) {
        try { $rows = $this->db->select('usuarios_padrao', '*', ['email' => 'eq.' . trim($email)], null, 1); return $rows[0] ?? false; }
        catch (Exception $e) { error_log('Erro em buscarPorEmail: '.$e->getMessage()); return false; }
    }

    public function buscarPorId($id) {
        try {
            $rows = $this->db->select('usuarios_padrao', 'id_usuario,nome,email,telefone,localizacao,preferencia_especie,preferencia_porte,preferencia_sexo,preferencia_idade', ['id_usuario'=>'eq.'.(int)$id], null, 1);
            return $rows[0] ?? false;
        } catch (Exception $e) { error_log('Erro em buscarPorId: '.$e->getMessage()); return false; }
    }

    public function cadastrar($nome,$email,$senha,$telefone=null,$localizacao=null,$preferenciaEspecie='qualquer',$preferenciaPorte='qualquer',$preferenciaSexo='qualquer',$preferenciaIdade='qualquer') {
        try {
            $data = [
                'nome'=>mb_substr(trim($nome),0,100), 'email'=>mb_substr(trim($email),0,100),
                'senha'=>password_hash($senha,PASSWORD_DEFAULT),
                'telefone'=>!empty($telefone)?mb_substr(trim($telefone),0,20):null,
                'localizacao'=>!empty($localizacao)?mb_substr(trim($localizacao),0,100):null,
                'preferencia_especie'=>in_array($preferenciaEspecie,['qualquer','cachorro','gato'],true)?$preferenciaEspecie:'qualquer',
                'preferencia_porte'=>in_array($preferenciaPorte,['qualquer','Pequeno','Médio','Grande'],true)?$preferenciaPorte:'qualquer',
                'preferencia_sexo'=>in_array($preferenciaSexo,['qualquer','F','M'],true)?$preferenciaSexo:'qualquer',
                'preferencia_idade'=>in_array($preferenciaIdade,['qualquer','filhote','jovem','adulto','idoso'],true)?$preferenciaIdade:'qualquer'
            ];
            return !empty($this->db->insert('usuarios_padrao',$data));
        } catch (Exception $e) { error_log('Erro em cadastrar usuario: '.$e->getMessage()); return false; }
    }

    public function atualizarSenha($id,$novoHash) {
        try { $this->db->update('usuarios_padrao',['senha'=>$novoHash],['id_usuario'=>'eq.'.(int)$id]); return true; }
        catch (Exception $e) { error_log('Erro em atualizarSenha: '.$e->getMessage()); return false; }
    }
}
