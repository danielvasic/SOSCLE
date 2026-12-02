<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$pocetna = rtrim((string) config_item('base_url'), '/') . '/';
?><!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo strip_tags($heading); ?> · SOSCLE</title>
<style>
	:root { --plava: #2563eb; --tekst: #1f2937; --sivo: #6b7280; --rub: #e5e7eb; }
	body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f3f5f9; color: var(--tekst);
		font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
	.kartica { max-width: 460px; margin: 24px 16px; padding: 32px 28px; text-align: center; background: #fff; border: 1px solid var(--rub);
		border-radius: 14px; box-shadow: 0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08); }
	.ikona { width: 48px; height: 48px; margin: 0 auto 12px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
		background: #fef2f2; color: #b91c1c; font-size: 24px; font-weight: 700; }
	h1 { font-size: 20px; margin: 0 0 8px; }
	.poruka, .poruka p { color: #4b5563; margin: 0 0 6px; }
	a.gumb { display: inline-block; margin-top: 16px; padding: 8px 16px; border-radius: 8px; background: var(--plava); color: #fff; text-decoration: none; font-weight: 500; }
</style>
</head>
<body>
	<div class="kartica">
		<div class="ikona" aria-hidden="true">!</div>
		<h1><?php echo $heading; ?></h1>
		<div class="poruka"><?php echo $message; ?></div>
		<a class="gumb" href="<?php echo htmlspecialchars($pocetna, ENT_QUOTES, 'UTF-8'); ?>">Na početnu</a>
	</div>
</body>
</html>
