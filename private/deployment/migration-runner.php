<?php
function wc_migration_manifest(): array
{
    $result = require __DIR__.'/migrations.php';
    foreach ($result as $id => &$entry) {
        $hash = hash_init('sha256');
        foreach ([$entry['script'], ...($entry['dependencies'] ?? [])] as $relative) {
            $path = dirname(__DIR__).'/'.$relative;
            if (!is_file($path)) throw new LogicException('Missing migration source: '.$id);
            hash_update($hash, $relative."\0".file_get_contents($path)."\0");
        }
        $entry['checksum'] = hash_final($hash);
    }
    return $result;
}
function wc_migration_verify(array $manifest, array $applied): void
{
    foreach ($applied as $id => $checksum) {
        if (!isset($manifest[$id])) throw new LogicException('Unknown applied migration: '.$id);
        if (!hash_equals($manifest[$id]['checksum'], $checksum)) throw new LogicException('Applied migration checksum changed: '.$id);
    }
}
function wc_migration_main(array $args): int
{
    $mode = $args[1] ?? '--plan';
    if (!in_array($mode,['--plan','--status','--apply'],true)) throw new InvalidArgumentException('Use --plan, --status or --apply [--database-config=/private/path.php].');
    $configPath = null;
    foreach (array_slice($args,2) as $arg) {
        if (!str_starts_with($arg,'--database-config=') || $configPath !== null) throw new InvalidArgumentException('Unexpected migration argument.');
        $configPath = realpath(substr($arg,18));
    }
    $manifest = wc_migration_manifest();
    if ($mode === '--plan') {
        foreach ($manifest as $id => $entry) echo $id.' '.$entry['checksum'].' '.$entry['script'].PHP_EOL;
        echo "Plan only: no database connection or writes. Media import/regeneration are separate explicit operations.\n";
        return 0;
    }
    // Deliberately no fallback to runtime credentials.
    if (!$configPath || !is_file($configPath)) throw new InvalidArgumentException('An explicit private migration database config is required.');
    $webRoot = realpath(dirname(__DIR__,2).'/web');
    if ($webRoot && str_starts_with($configPath,$webRoot.'/')) throw new InvalidArgumentException('Migration database config must be outside the web root.');
    $config = require $configPath;
    foreach (['host','name','user','pass'] as $key) if (!is_string($config[$key] ?? null)) throw new InvalidArgumentException('Invalid migration database config.');
    if (!preg_match('/^[a-zA-Z0-9_.-]+$/D',$config['host']) || !preg_match('/^[a-zA-Z0-9_-]+$/D',$config['name'])) throw new InvalidArgumentException('Invalid migration database host/name.');
    $db = new PDO('mysql:host='.$config['host'].';dbname='.$config['name'].';charset=utf8mb4',$config['user'],$config['pass'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false,
    ]);
    $db->exec("SET time_zone = '+00:00'");
    $exists = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wc_schema_migrations'")->fetchColumn();
    if ($mode === '--status') {
        $applied = $exists ? wc_migration_applied($db) : [];
        wc_migration_verify($manifest,$applied);
        foreach ($manifest as $id=>$entry) echo (isset($applied[$id])?'applied ':'pending ').$id.PHP_EOL;
        return 0;
    }
    // Install must not create or derive environment configuration.
    if (!is_file(dirname(__DIR__).'/commerce/config.php')) throw new LogicException('Provision private commerce configuration before applying migrations.');
    $lock = wc_migration_lock($db,$config['name']);
    try {
        $db->exec('CREATE TABLE IF NOT EXISTS wc_schema_migrations (id VARCHAR(80) PRIMARY KEY,checksum CHAR(64) NOT NULL,status VARCHAR(12) NOT NULL,applied_at DATETIME NULL) ENGINE=InnoDB');
        wc_migration_apply($db, $manifest, static function (string $id) use ($configPath): void {
            // Each legacy script receives a fresh PHP process; no shell is involved.
            $errorLog = tempnam(sys_get_temp_dir(),'bfd-migration-');
            if ($errorLog === false || !chmod($errorLog,0600)) throw new LogicException('Cannot create private migration error log.');
            $pipes = [];
            $process = proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-d','error_log='.$errorLog,__DIR__.'/migration-process.php',$id,$configPath],
                [0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes);
            if (!is_resource($process)) throw new LogicException('Cannot start migration process: '.$id);
            fclose($pipes[0]);
            while (!feof($pipes[1])) fread($pipes[1],8192);
            fclose($pipes[1]);
            if (proc_close($process) !== 0) throw new LogicException('Migration failed: '.$id.'. Private diagnostic log: '.$errorLog.'. Reconcile partial changes before retry.');
            unlink($errorLog);
        });
    } finally {
        $statement=$db->prepare('SELECT RELEASE_LOCK(?)'); $statement->execute([$lock]);
    }
    return 0;
}

function wc_migration_applied(PDO $db): array
{
    $applied = [];
    foreach ($db->query('SELECT id,checksum,status FROM wc_schema_migrations')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ($row['status'] !== 'applied') throw new LogicException('Incomplete migration requires operator reconciliation: '.$row['id']);
        $applied[$row['id']] = $row['checksum'];
    }
    return $applied;
}
/** Ledger operations are shared by the CLI and isolated temporary-table tests. */
function wc_migration_apply(PDO $db, array $manifest, callable $execute): void
{
    $applied = wc_migration_applied($db);
    wc_migration_verify($manifest,$applied);
    foreach ($manifest as $id=>$entry) {
        if (isset($applied[$id])) { echo 'skip '.$id.PHP_EOL; continue; }
        $statement=$db->prepare("INSERT INTO wc_schema_migrations (id,checksum,status) VALUES (?,?,'running')");
        $statement->execute([$id,$entry['checksum']]);
        $execute($id);
        $statement=$db->prepare("UPDATE wc_schema_migrations SET status='applied',applied_at=UTC_TIMESTAMP() WHERE id=? AND checksum=?");
        $statement->execute([$id,$entry['checksum']]);
        echo 'applied '.$id.PHP_EOL;
    }
}

function wc_migration_lock(PDO $db,string $database): string
{
    $lock = 'wc-migrate:'.substr(hash('sha256',$database),0,40);
    $statement=$db->prepare('SELECT GET_LOCK(?,0)');$statement->execute([$lock]);
    if((int)$statement->fetchColumn()!==1)throw new LogicException('Another migration process holds the database lock.');
    return $lock;
}
