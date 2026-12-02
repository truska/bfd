<?php
/** Separate CMS cookies and database storage avoid storefront activity/PHP file cleanup ending admin sessions. */
final class WcCmsSessionHandler implements SessionHandlerInterface,SessionUpdateTimestampHandlerInterface {
    private ?string $lock=null;
    public function __construct(private PDO $db){}
    private function acquire(string $id):void {
        $name='wc-cms:'.substr(hash('sha256',$id),0,56);
        if($this->lock===$name)return;
        $this->release();$q=$this->db->prepare('SELECT GET_LOCK(?,10)');$q->execute([$name]);
        if((int)$q->fetchColumn()!==1)throw new RuntimeException('CMS session is busy. Please retry.');$this->lock=$name;
    }
    private function release():void {if($this->lock!==null){$q=$this->db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$this->lock]);$this->lock=null;}}

    public function open(string $path,string $name):bool{return true;}
    public function close():bool{$this->release();return true;}
    public function read(string $id):string|false{$this->acquire($id);$q=$this->db->prepare('SELECT data FROM wc_admin_sessions WHERE id=? AND expires_at>UTC_TIMESTAMP()');$q->execute([$id]);$value=$q->fetchColumn();return $value===false?'':$value;}
    public function write(string $id,string $data):bool{$this->acquire($id);$q=$this->db->prepare('INSERT INTO wc_admin_sessions (id,data,expires_at) VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 12 HOUR)) ON DUPLICATE KEY UPDATE data=VALUES(data),expires_at=VALUES(expires_at)');return $q->execute([$id,$data]);}
    public function destroy(string $id):bool{$q=$this->db->prepare('DELETE FROM wc_admin_sessions WHERE id=?');return $q->execute([$id]);}
    public function gc(int $max_lifetime):int|false{return $this->db->exec('DELETE FROM wc_admin_sessions WHERE expires_at<=UTC_TIMESTAMP()');}
    public function validateId(string $id):bool{$q=$this->db->prepare('SELECT 1 FROM wc_admin_sessions WHERE id=? AND expires_at>UTC_TIMESTAMP()');$q->execute([$id]);return (bool)$q->fetchColumn();}
    public function updateTimestamp(string $id,string $data):bool{return $this->write($id,$data);}
}
function wc_cms_session_start(PDO $db):void {
    session_name('wc_cms_session');ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.gc_maxlifetime','43200');ini_set('session.gc_probability','1');ini_set('session.gc_divisor','100');
    session_set_cookie_params(['lifetime'=>43200,'path'=>'/wccms','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    session_set_save_handler(new WcCmsSessionHandler($db),true);session_start();
}
