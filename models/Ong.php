<?php
require_once __DIR__ . '/../config/database.php';

class Ong {
    private $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function buscarPorEmail($email) {
        try { $rows=$this->db->select('usuarios_ongs','*',['email'=>'eq.'.trim($email)],null,1); return $rows[0]??false; }
        catch(Exception $e){ error_log('Erro em buscarPorEmail (Ong): '.$e->getMessage()); return false; }
    }
    public function buscarPorId($id) {
        try { $rows=$this->db->select('usuarios_ongs','id_ong,nome_ong,email,telefone,localizacao,disponibilidade,latitude,longitude',['id_ong'=>'eq.'.(int)$id],null,1); return $rows[0]??false; }
        catch(Exception $e){ error_log('Erro em buscarPorId (Ong): '.$e->getMessage()); return false; }
    }
    public function cadastrar($nome_ong,$email,$senha,$telefone='',$localizacao='',$disponibilidade=1,$latitude=null,$longitude=null) {
        try {
            $data=[
                'nome_ong'=>mb_substr(trim($nome_ong),0,100), 'email'=>mb_substr(trim($email),0,100),
                'senha_ong'=>password_hash($senha,PASSWORD_DEFAULT), 'telefone'=>substr(preg_replace('/\D/','',(string)$telefone),0,11),
                'localizacao'=>mb_substr(trim($localizacao),0,100), 'disponibilidade'=>!empty($disponibilidade),
                'latitude'=>($latitude!==''&&is_numeric($latitude))?(float)$latitude:null,
                'longitude'=>($longitude!==''&&is_numeric($longitude))?(float)$longitude:null
            ];
            return !empty($this->db->insert('usuarios_ongs',$data));
        } catch(Exception $e){ error_log('Erro ao cadastrar ONG: '.$e->getMessage()); return false; }
    }
    public function atualizarSenha($id,$novoHash) {
        try { $this->db->update('usuarios_ongs',['senha_ong'=>$novoHash],['id_ong'=>'eq.'.(int)$id]); return true; }
        catch(Exception $e){ error_log('Erro em atualizarSenha (Ong): '.$e->getMessage()); return false; }
    }
    public function listarAtivas() {
        try { return $this->db->select('usuarios_ongs','id_ong,nome_ong,email,telefone,localizacao,disponibilidade,latitude,longitude',['disponibilidade'=>'eq.true','latitude'=>'not.is.null','longitude'=>'not.is.null'],'id_ong.asc'); }
        catch(Exception $e){ error_log('Erro em listarAtivas (Ong): '.$e->getMessage()); return []; }
    }
}
