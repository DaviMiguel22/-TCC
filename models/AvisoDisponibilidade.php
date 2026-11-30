<?php
require_once __DIR__ . '/../config/database.php';
class AvisoDisponibilidade {
    private $db;
    public function __construct() { $this->db = Database::getConnection(); }
    public function inscrever($usuario, $animal, $telefone) {
        $digitos = preg_replace('/\\D+/', '', $telefone);
        if (strlen($digitos) === 11 && $digitos[0] !== '0') $digitos = '55' . $digitos;
        if (!preg_match('/^55[1-9][0-9]{10}$/', $digitos)) return false;
        try {
            $existentes = $this->db->select('avisos_disponibilidade','id,estado',[
                'usuario_id'=>'eq.'.(int)$usuario, 'animal_id'=>'eq.'.(int)$animal],null,1);
            $dados=['telefone'=>'+'.$digitos,'estado'=>'pendente'];
            if ($existentes) $this->db->update('avisos_disponibilidade',$dados,['id'=>'eq.'.(int)$existentes[0]['id']]);
            else $this->db->insert('avisos_disponibilidade',$dados+['usuario_id'=>(int)$usuario,'animal_id'=>(int)$animal]);
            return true;
        } catch (Throwable $e) { error_log('Erro aviso SMS: '.$e->getMessage()); return false; }
    }
    public function notificar($animalId, $nome) {
        if (!$this->configurado()) { error_log('SMS não configurado; avisos mantidos pendentes.'); return; }
        try {
            $avisos=$this->db->select('avisos_disponibilidade','*',[
                'animal_id'=>'eq.'.(int)$animalId,'estado'=>'eq.pendente']);
            foreach ($avisos as $aviso) {
                // Reivindica antes de enviar para reduzir duplicação por requisições simultâneas.
                $reivindicado = $this->db->update('avisos_disponibilidade',['estado'=>'processando'],[
                    'id'=>'eq.'.(int)$aviso['id'],'estado'=>'eq.pendente']);
                $ok=$this->enviarSms($aviso['telefone'], 'M.A.V.I.: '.$this->limitarNome($nome).' está disponível para adoção! Acesse o site para conferir.');
                $this->db->update('avisos_disponibilidade',['estado'=>$ok?'enviado':'pendente'],[
                    'id'=>'eq.'.(int)$aviso['id']]);
            }
        } catch(Throwable $e) { error_log('Erro ao notificar: '.$e->getMessage()); }
    }
    private function limitarNome($nome) {
        if (function_exists('mb_substr')) return mb_substr($nome, 0, 30, 'UTF-8');
        return substr($nome, 0, 90);
    }
    private function configurado() {
        return (getenv('TWILIO_ACCOUNT_SID') ?: ($_ENV['TWILIO_ACCOUNT_SID'] ?? '')) &&
            (getenv('TWILIO_AUTH_TOKEN') ?: ($_ENV['TWILIO_AUTH_TOKEN'] ?? '')) &&
            (getenv('TWILIO_FROM_NUMBER') ?: ($_ENV['TWILIO_FROM_NUMBER'] ?? ''));
    }
    private function enviarSms($telefone,$mensagem) {
        $sid=getenv('TWILIO_ACCOUNT_SID') ?: ($_ENV['TWILIO_ACCOUNT_SID'] ?? '');
        $token=getenv('TWILIO_AUTH_TOKEN') ?: ($_ENV['TWILIO_AUTH_TOKEN'] ?? '');
        $origem=getenv('TWILIO_FROM_NUMBER') ?: ($_ENV['TWILIO_FROM_NUMBER'] ?? '');
        if (!$sid || !$token || !$origem) { error_log('SMS pendente: configure Twilio no .env'); return false; }
        if (!function_exists('curl_init')) { error_log('SMS: extensão PHP curl não habilitada.'); return false; }
        $ch=curl_init('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['To'=>$telefone,'From'=>$origem,'Body'=>$mensagem]),
            CURLOPT_USERPWD=>$sid.':'.$token,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12]);
        $res=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if ($res === false || $code < 200 || $code >= 300) { error_log('Twilio SMS falhou: HTTP '.(int)$code); return false; }
        return true;
    }
}
