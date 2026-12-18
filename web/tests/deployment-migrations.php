<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('WC_MAIL_TEST_MODE',true);
require dirname(__DIR__,2).'/private/dbcon.php';
require dirname(__DIR__,2).'/private/deployment/migration-runner.php';
function migrationCheck(bool $ok,string $why): void { if (!$ok) throw new RuntimeException($why); }
function migrationReject(callable $call): void { try { $call(); } catch (LogicException $e) { return; } throw new RuntimeException('Unsafe migration accepted'); }
// Shadows any real ledger only for this connection. No deployment migration executes.
$conn->exec('CREATE TEMPORARY TABLE wc_schema_migrations (id VARCHAR(80) PRIMARY KEY,checksum CHAR(64) NOT NULL,status VARCHAR(12) NOT NULL,applied_at DATETIME NULL)');
$conn->exec('CREATE TEMPORARY TABLE migration_fixture (id INT PRIMARY KEY,value INT NOT NULL)');
$manifest=['test-001'=>['checksum'=>hash('sha256','first')],'test-002'=>['checksum'=>hash('sha256','second')]];
// Verify the real advisory-lock helper against an independent connection.
$cfg=require dirname(__DIR__,2).'/private/database.php';
$other=new PDO('mysql:host='.$cfg['host'].';dbname='.$cfg['name'].';charset=utf8mb4',$cfg['user'],$cfg['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
unset($cfg);
$lockName='test-'.bin2hex(random_bytes(12));
$lock=wc_migration_lock($conn,$lockName);
try {
    migrationReject(fn()=>wc_migration_lock($other,$lockName));
} finally {
    $conn->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
}
$lock=wc_migration_lock($other,$lockName);
$other->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
$other=null;
$calls=0;
$apply=function(string $id)use($conn,&$calls){$calls++;$conn->prepare('INSERT INTO migration_fixture VALUES (?,1)')->execute([$calls]);};
ob_start();
try {
    wc_migration_apply($conn,$manifest,$apply);
    migrationCheck($calls===2,'First apply did not execute both migrations');
    migrationCheck(count(wc_migration_applied($conn))===2,'Completion was not recorded');
    wc_migration_apply($conn,$manifest,$apply);
    migrationCheck($calls===2,'Second apply repeated completed migrations');
    $changed=$manifest;$changed['test-001']['checksum']=hash('sha256','changed');
    migrationReject(fn()=>wc_migration_apply($conn,$changed,$apply));
    migrationReject(fn()=>wc_migration_apply($conn,['test-002'=>$manifest['test-002']],$apply));
    migrationCheck($calls===2,'Drift ran migration code');
    $failing=$manifest+['test-003'=>['checksum'=>hash('sha256','failure')],'test-004'=>['checksum'=>hash('sha256','later')]];
    migrationReject(fn()=>wc_migration_apply($conn,$failing,static function(){throw new LogicException('Synthetic migration failure');}));
    migrationCheck($conn->query("SELECT status FROM wc_schema_migrations WHERE id='test-003'")->fetchColumn()==='running','Failure did not leave an incomplete marker');
    migrationCheck(!$conn->query("SELECT id FROM wc_schema_migrations WHERE id='test-004'")->fetchColumn(),'Runner continued after failure');
    migrationReject(fn()=>wc_migration_apply($conn,$failing,$apply));
    migrationCheck($calls===2,'Incomplete migration retried automatically');
    migrationReject(fn()=>wc_migration_main(['migrate.php','--apply']));
    migrationReject(fn()=>wc_migration_main(['migrate.php','--invalid']));
    $real=wc_migration_manifest();migrationCheck(count($real)===13&&isset($real['013-basket-activity-ip']),'Migration manifest incomplete');
    migrationCheck($real===wc_migration_manifest(),'Manifest checksums unstable');
} finally { ob_end_clean(); }
echo "PASS migration ledger first apply/no-op repeat, checksum drift, unknown/incomplete migration rejection, stop-on-failure, explicit credentials and cross-connection locking (temporary tables; no migration scripts executed).\n";
