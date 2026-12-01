<?php
require_once __DIR__ . '/../config/database.php';

class Doacao {
    private $db;
    public function __construct(){ $this->db=Database::getConnection(); }

    public function garantirOngsIniciais(){
        try {
            $rows=$this->db->select('usuarios_ongs','id_ong',[],null,1);
            if(count($rows)===0){
                $hash=password_hash('ong123456',PASSWORD_DEFAULT);
                $this->db->insert('usuarios_ongs',[
                    'id_ong'=>1,'nome_ong'=>'M.A.V.I. Matriz','email'=>'contato@apoiopet.org','senha_ong'=>$hash,'telefone'=>'11988887777','localizacao'=>'São Paulo - SP','disponibilidade'=>true
                ]);
                $this->db->insert('usuarios_ongs',[
                    'id_ong'=>2,'nome_ong'=>'Amigo Pet Resgate','email'=>'resgate@amigopet.org','senha_ong'=>$hash,'telefone'=>'11977776666','localizacao'=>'Campinas - SP','disponibilidade'=>true
                ]);
            }
        } catch(Exception $e){ error_log('Erro em garantirOngsIniciais: '.$e->getMessage()); }
    }
    public function listarOngs(){
        try {
            $ongs = $this->db->select('usuarios_ongs','*',['disponibilidade'=>'eq.true'],'id_ong.asc');
            if (empty($ongs) && Database::isConfigured()) {
                $this->garantirOngsIniciais();
                $ongs = $this->db->select('usuarios_ongs','*',['disponibilidade'=>'eq.true'],'id_ong.asc');
            }
            return !empty($ongs) ? $ongs : $this->obterOngsFallback();
        } catch(Exception $e){
            error_log('Erro em listarOngs: '.$e->getMessage());
            return $this->obterOngsFallback();
        }
    }

    public function obterOngsFallback(): array {
        return [
            [
                'id_ong' => 1,
                'nome_ong' => 'M.A.V.I. Matriz',
                'email' => 'contato@apoiopet.org',
                'telefone' => '11988887777',
                'localizacao' => 'São Paulo - SP',
                'disponibilidade' => true
            ],
            [
                'id_ong' => 2,
                'nome_ong' => 'Amigo Pet Resgate',
                'email' => 'resgate@amigopet.org',
                'telefone' => '11977776666',
                'localizacao' => 'Campinas - SP',
                'disponibilidade' => true
            ]
        ];
    }
    public function registrarDoacao($idUsuario,$idOng,$nome,$email,$telefone,$observacao=''){
        try{
            $data=['id_usuario'=>(int)$idUsuario,'id_ong'=>(int)$idOng,'nome'=>mb_substr(trim($nome),0,30),'email'=>mb_substr(trim($email),0,100),'telefone'=>substr(preg_replace('/\D/','',$telefone),0,20),'observacao'=>mb_substr(trim($observacao),0,255)];
            return !empty($this->db->insert('doacaoes',$data));
        }catch(Exception $e){error_log('Erro em registrarDoacao: '.$e->getMessage());return false;}
    }
}
