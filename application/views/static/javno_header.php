<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo isset($naslov) ? $naslov . ' · SOSCLE' : 'SOSCLE'; ?></title>
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/bootstrap/css/bootstrap.css"); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/mojStil.css") . "?v=" . SOSCLE_VERZIJA; ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/soscle.css") . "?v=" . SOSCLE_VERZIJA; ?>" />
<link rel="icon" type="image/svg+xml" href="<?php echo base_url("stil/moj_stil/logo.svg"); ?>" />
<script type="text/javascript">var CI_ROOT = "<?php echo base_url(); ?>";</script>
</head>
<body class="javno">
<div class="javno-logo">
	<a href="<?php echo site_url('loginKorisnika/index'); ?>"><img src="<?php echo base_url('stil/moj_stil/logo.svg'); ?>" alt="" />SOSCLE</a>
	<div class="javno-podnaslov">Sustav za učenje s otvorenim SCORM sadržajem</div>
</div>
