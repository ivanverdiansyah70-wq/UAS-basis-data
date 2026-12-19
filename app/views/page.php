<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?=h(csrfToken())?>"><meta name="theme-color" content="#f7f8fc">
  <title><?=h($title)?> · Roda</title>
  <link rel="stylesheet" href="<?=asset('tailwind.css')?>"><link rel="stylesheet" href="<?=asset('dashboard.css')?>">
  <link rel="stylesheet" href="<?=asset('app.css')?>"><script src="<?=asset('app.js')?>" type="module"></script>
</head>
<body data-page="<?=h($page)?>" data-detail-id="<?=h(is_string($_GET['id']??null)?$_GET['id']:'')?>">
<a class="skip-link" href="#main">Lewati navigasi</a>
<?php if(in_array($page,$admin,true)): ?>
<div class="layout">
 <aside class="sidebar" id="sidebar">
   <a class="brand" href="index.php?page=dashboard"><span class="brand-mark">R</span><span>Roda<span class="brand-caption">Panel petugas</span></span></a>
   <nav class="navigation" aria-label="Navigasi petugas">
     <?php foreach(['dashboard'=>'Dashboard','fleet'=>'Armada & kategori','applications'=>'Pengajuan & sewa','settings'=>'Pengaturan'] as $key=>$label): ?>
     <a class="nav-link" href="index.php?page=<?=h($key)?>" <?=($page===$key||($page==='detail'&&$key==='applications'))?'aria-current="page"':''?>><?=h($label)?></a>
     <?php endforeach; ?>
     <a class="nav-link" href="index.php">Katalog publik</a>
   </nav><div class="sidebar-source"><div><strong><?=h($staff['nama'])?></strong><button type="button" class="button" data-logout>Keluar</button></div></div>
 </aside>
 <div class="workspace"><header class="topbar"><button class="button mobile-menu" id="nav-toggle" aria-expanded="false" aria-controls="sidebar">Menu</button><span>Panel petugas / <?=h($title)?></span></header>
<?php else: ?>
<header class="public-header"><a class="brand" href="index.php"><span class="brand-mark">R</span><span>Roda<span class="brand-caption">Penyewaan mobil</span></span></a><nav aria-label="Navigasi publik"><a href="index.php" <?= $page==='catalog'?'aria-current="page"':''?>>Katalog</a><a href="index.php?page=track" <?= $page==='track'?'aria-current="page"':''?>>Lacak</a><a class="button" href="index.php?page=<?=$staff?'dashboard':'login'?>"><?=$staff?'Panel petugas':'Petugas'?></a></nav></header>
<?php endif; ?>
<main id="main" class="main-content app-main"><div class="page-heading"><div><h1><?=h($title)?></h1>
<?php if($page==='catalog'): ?><p>Pilih satu atau beberapa unit yang tersedia untuk sewa lepas kunci.</p><?php endif; ?></div></div>
<p id="notice" class="notice" role="status" hidden></p>
<div id="app" aria-live="polite"><p>Memuat…</p></div>
</main>
<?php if(in_array($page,$admin,true)): ?></div></div><?php endif; ?>
</body></html>
