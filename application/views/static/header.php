
<!DOCTYPE html>
<html lang="hr">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $naslov ?> · SOSCLE</title>
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/bootstrap/css/bootstrap.css"); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/mojStil.css") . "?v=" . SOSCLE_VERZIJA; ?>" />

<link type="text/css" rel="stylesheet" media="all" href="<?php echo base_url("stil/chat/css/chat.css"); ?>" />
<link type="text/css" rel="stylesheet" media="all" href="<?php echo base_url("stil/chat/css/screen.css"); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/soscle.css") . "?v=" . SOSCLE_VERZIJA; ?>" />
<link rel="icon" type="image/svg+xml" href="<?php echo base_url("stil/moj_stil/logo.svg"); ?>" />

<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.7.2/jquery.js"></script>
<script type="text/javascript" src="<?php echo base_url("js/csrf.js") . "?v=" . SOSCLE_VERZIJA; ?>"></script>


<script type="text/javascript" src="<?php echo base_url("js/timeago.jquery.js"); ?>"></script>
<script type="text/javascript" src="<?php echo base_url("stil/nicedit/nicEdit.js"); ?>"></script>
<script type="text/javascript">
        var CI_ROOT = "<?php echo base_url() ?>";
		var STATUS = "<?php echo $logiraniKorisnik['status']; ?>";
		bkLib.onDomLoaded(function() { 	
			new nicEditors.allTextAreas({maxHeight:250, iconsPath : '<?php echo base_url('stil/nicedit/nicEditorIcons.gif');?>'});
		});
</script>

</head>

<body>
<div class="navbar navbar-fixed-top">
	<div class="navbar-inner">
    	<div class="fluid-container">
        	<a class="btn btn-navbar" data-toggle="collapse" data-target=".nav-collapse">
              <span class="icon-bar"></span>
              <span class="icon-bar"></span>
              <span class="icon-bar"></span>
            </a>
        	<a class="brand" id="logo" href="<?php echo site_url('profil/index'); ?>"><img src="<?php echo base_url('stil/moj_stil/logo.svg'); ?>" alt="" />SOSCLE</a>
            <div class="nav-collapse">
            	<ul class="nav">
                	<li <?php if (isset ($pocetna)) { ?>class="active"<?php } ?>><a href="<?php echo site_url('profil/index'); ?>">Početna</a></li>
                    <li <?php if (isset ($forumi)) { ?>class="active"<?php } ?>><a href="<?php  echo site_url ('forumi'); ?>">Forumi</a></li>
                    <li class="divider-vertical"></li>
                    <li class="dropdown">
                    	<a href="#" class="dropdown-toggle" data-toggle="dropdown">Kolegiji <b class="caret"></b></a>
                    	<ul class="dropdown-menu">
                        <div id="dropdown-innerdiv" class="facebook-scroll">
                        	<?php 
							if (isset($id_kolegija))
								echo daj_meni_kolegija($logiraniKorisnik, $id_kolegija);
							else
								echo daj_meni_kolegija($logiraniKorisnik);
							?>
                       </div>
                       </ul>
                    </li>
                </ul>
                <form class="navbar-search pull-left trazilica" onsubmit="return false;" role="search">
                	<svg class="trazilica-ikona" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.75" fill="none" stroke="currentColor" stroke-width="2"/><path d="m13 13 4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                	<input type="search" class="search-query" id="pretrazi" placeholder="Traži korisnike" autocomplete="off" aria-label="Traži korisnike" aria-controls="rezultati" />
                	<kbd class="trazilica-precac" title="Prečac: /">/</kbd>
                    <div id="rezultati" role="listbox" aria-label="Rezultati pretrage"></div>
                </form>
                <ul class="nav pull-right">
                	<li class="dropdown">
                    	<a class="dropdown-toggle" data-toggle="dropdown" href="#"><?php echo $logiraniKorisnik['ime']. " " .$logiraniKorisnik['prezime']; ?><b class="caret"></b></a>
                    	<ul class="dropdown-menu">
							<?php generirajMeni($logiraniKorisnik['uloga'], isset($aktivan) ? $aktivan : ''); ?>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>