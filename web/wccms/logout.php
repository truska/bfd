<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
wc_csrf_check('admin');unset($_SESSION['wc_admin_id'],$_SESSION['wc_admin_last_active'],$_SESSION['wc_csrf_admin'],$_SESSION['wc_admin_signed_in'],$_SESSION['wc_admin_auth_version'],$_SESSION['wc_pending_admin_auth']);
session_regenerate_id(true);wc_redirect('/wccms/login.php');
