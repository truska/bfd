<?php
$definition=$log['definition'];
$query=array_filter($log['filters']+['sort'=>$log['sort'],'direction'=>$log['direction']],static fn($v)=>$v!=='');
// Preserve an explicit empty email-status filter across sorting/paging/detail links.
if($logKind==='emails')$query['status']=$log['filters']['status'];
$link=static fn(array $changes)=>'?'.http_build_query(array_merge($query,$changes));
foreach($log['errors'] as $error)echo '<p class="alert alert-warning" role="alert">'.wc_e($error).'</p>';
?>
<?php if($detail): ?>
<section class="card mb-3" aria-labelledby="log-entry-heading"><div class="card-body">
<h2 class="h5" id="log-entry-heading">Entry #<?=(int)$detail['id']?></h2><dl class="row mb-0">
<?php foreach($definition['columns'] as $key=>[$label]): ?><dt class="col-sm-3"><?=wc_e($label)?></dt><dd class="col-sm-9 text-break"><?=wc_e(wc_logs_cell($logKind,$key,$detail))?></dd><?php endforeach; ?>
<?php if($logKind==='emails'): ?>
<?php foreach(['cc_json'=>'Requested CC','bcc_json'=>'Requested BCC','reply_to_json'=>'Requested Reply-To'] as $key=>$label): ?><dt class="col-sm-3"><?=$label?></dt><dd class="col-sm-9 text-break"><?=wc_e(wc_logs_addresses($detail[$key]??null))?></dd><?php endforeach; ?>
<dt class="col-sm-3">Next Available</dt><dd class="col-sm-9"><?=wc_e(wc_local_date($detail['available_at']))?></dd>
<dt class="col-sm-3">Last Error</dt><dd class="col-sm-9 text-break"><?=wc_e($detail['last_error']?:'—')?></dd>
<?php else: foreach(wc_logs_action_details($detail['details_json']) as $label=>$value): ?>
<dt class="col-sm-3"><?=wc_e($label)?></dt><dd class="col-sm-9 text-break"><?=wc_e($value)?></dd>
<?php endforeach; endif; ?></dl><a class="btn btn-sm btn-outline-secondary mt-2" href="<?=wc_e($link(['page'=>$log['page']]))?>">Close Details</a>
</div></section>
<?php endif; ?>
<div class="card cms-table-card"><form method="get"><input type="hidden" name="sort" value="<?=wc_e($log['sort'])?>"><input type="hidden" name="direction" value="<?=wc_e($log['direction'])?>">
<div class="cms-table-toolbar"><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="all">Select All</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="none">Deselect All</button></div><span><?=number_format($log['count'])?> Entries <span class="cms-selection-count" aria-live="polite"></span></span><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="?">Clear Filters</a><button class="btn btn-sm btn-primary">Search</button></div></div>
<div class="table-responsive"><table class="table table-striped align-middle cms-data-table" data-cms-table><thead><tr><th><input type="checkbox" data-select-all class="form-check-input" aria-label="Select all log entries on this page"></th>
<?php foreach($definition['columns'] as $key=>[$label,$sql,$type]): ?><th><a class="cms-table-sort" href="<?=wc_e($link(['sort'=>$key,'direction'=>$log['sort']===$key&&$log['direction']==='asc'?'desc':'asc','page'=>1]))?>"><?=wc_e($label)?> <i class="fas fa-sort" aria-hidden="true"></i></a>
<?php if($type==='status'): ?><select class="form-select form-select-sm" name="<?=$key?>" aria-label="Filter <?=wc_e($label)?>"><option value="">All</option><?php foreach(['sent'=>'Sent','pending'=>'Pending','sending'=>'Sending','failed'=>'Failed'] as $value=>$text): ?><option value="<?=$value?>" <?=$log['filters'][$key]===$value?'selected':''?>><?=$text?></option><?php endforeach; ?></select>
<?php else: ?><input class="form-control form-control-sm" name="<?=$key?>" value="<?=wc_e($log['filters'][$key])?>" aria-label="Filter <?=wc_e($label)?>" placeholder="<?=$type==='date'?'DD/MM/YYYY':'Search…'?>"><?php endif; ?></th><?php endforeach; ?>
<th class="cms-actions-cell">Actions</th></tr></thead><tbody>
<?php foreach($log['rows'] as $row): ?><tr><td><input type="checkbox" data-select-row class="form-check-input" value="<?=(int)$row['id']?>" aria-label="Select log entry <?=(int)$row['id']?>"></td>
<?php foreach($definition['columns'] as $key=>[$label]): ?><td class="<?=$key==='subject'||$key==='recipient'?'text-break':'text-nowrap'?>"><?=wc_e(wc_logs_cell($logKind,$key,$row))?></td><?php endforeach; ?>
<td class="cms-actions-cell"><a class="btn btn-sm btn-outline-secondary cms-action-button" href="<?=wc_e($link(['page'=>$log['page'],'view'=>(int)$row['id']]))?>" title="View Log Entry" aria-label="View Log Entry <?=(int)$row['id']?>"><i class="fas fa-eye" aria-hidden="true"></i></a></td></tr><?php endforeach; ?>
<?php if(!$log['rows']): ?><tr><td colspan="<?=count($definition['columns'])+2?>" class="text-center py-4">No log entries match these filters.</td></tr><?php endif; ?></tbody></table></div>
<div class="cms-table-footer"><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="all">Select All</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="none">Deselect All</button></div><span>Page <?=$log['page']?> of <?=$log['pages']?> · 20 per page</span><nav class="d-flex gap-2" aria-label="Log pages"><?php if($log['page']>1): ?><a class="btn btn-sm btn-outline-secondary" href="<?=wc_e($link(['page'=>$log['page']-1]))?>">Previous</a><?php endif; ?><?php if($log['page']<$log['pages']): ?><a class="btn btn-sm btn-outline-secondary" href="<?=wc_e($link(['page'=>$log['page']+1]))?>">Next</a><?php endif; ?></nav></div>
</form></div>
