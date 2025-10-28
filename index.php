<?php
require_once __DIR__.'/auth.php';

$REP_ACCOUNTS = ['sophie','vanessa','andre','pharmacie','sarah','olga'];
if (in_array(strtolower($_SESSION['user']), $REP_ACCOUNTS, true)) {
    header('Location: history.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Nouvel envoi – Parcel Tracker</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand">LHR - Suivis</span>
    <div class="d-flex">
      <a class="btn btn-outline-light me-2" href="history.php">Historique</a>
	  <?php
		// utilisateurs autorisés à voir le lien
		$DASH_USERS = ['admin', 'andre', 'michel'];
		if (in_array(strtolower($_SESSION['user']), $DASH_USERS, true)): ?>
		<a class="btn btn-outline-light me-2" href="dashboard.php">Dashboard</a>
	<?php endif; ?>
      <?php if ($_SESSION['user']==='admin'): ?>
        <a class="btn btn-outline-light me-2" href="admin.php">Admin</a>
      <?php endif; ?>
      <a class="btn btn-light" href="logout.php">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="card p-4">
        <h2 class="h5 mb-3">Enregistrer un nouvel envoi</h2>
        <form action="save_shipment.php" method="post" id="formShipment" novalidate>
          <div class="mb-3">
            <label class="form-label">Numéro de suivi</label>
            <input type="text" name="tracking_number" id="tracking_number" class="form-control" required autofocus>
            <div class="small text-muted">Transporteur détecté : <span id="carrierLabel">—</span></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Nom du client</label>
            <input list="clients" name="client_name" id="client_name" class="form-control" required>
            <datalist id="clients"></datalist>
          </div>
          <div class="mb-3">
            <label class="form-label">Code postal</label>
            <input type="text" name="postal_code" id="postal_code" class="form-control" pattern="^[0-9]{4}$">
          </div>
          <div class="mb-3">
            <label class="form-label">Email du client (optionnel)</label>
            <input type="email" name="client_email" id="client_email" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Représentante</label>
            <select name="representative" id="representative" class="form-select">
              <option value="autre">Autre</option>
              <option value="sophie">Sophie</option>
              <option value="vanessa">Vanessa</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Entité expéditrice</label>
            <select name="entity" class="form-select" required>
              <option value="pharmacie">Pharmacie de Chénens</option>
              <option value="laboratoire">Laboratoire Reboh &amp; fils SA</option>
            </select>
          </div>
          <!-- Champ hidden pour debug si besoin -->
          <input type="hidden" name="carrier" id="carrier">
          <div class="mb-3">
            <label class="form-label">Date d'envoi</label>
            <input type="date" name="send_date" class="form-control" value="<?=date('Y-m-d')?>" required>
          </div>
          <button class="btn btn-primary w-100">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function guessCarrier(t){
  t=t.trim().toUpperCase();
  if(/^(JD|JJD|00|0034)/.test(t) || /^[0-9]{10,12}$/.test(t)){return 'DHL';}
  if(/CH$/.test(t) || /^[0-9\.]{18,22}$/.test(t)){return 'Poste';}
  return 'Autre';
}
fetch('clients.php').then(r=>r.json()).then(list=>{
  const dl=document.getElementById('clients');
  list.forEach(c=>{
    const opt=document.createElement('option');
    opt.value=c.name;
    opt.dataset.email=c.email||'';
    opt.dataset.postal=c.postal_code||'';
    opt.dataset.rep=c.representative||'autre';
    dl.appendChild(opt);
  });
});
document.getElementById('tracking_number').addEventListener('input',e=>{
  const c=guessCarrier(e.target.value);
  document.getElementById('carrierLabel').textContent=c;
  document.getElementById('carrier').value=c.toLowerCase();
});
document.getElementById('client_name').addEventListener('change',()=>{
  const val=document.getElementById('client_name').value;
  const opt=[...document.querySelectorAll('#clients option')].find(o=>o.value===val);
  if(opt){
    document.getElementById('client_email').value=opt.dataset.email;
    document.getElementById('postal_code').value=opt.dataset.postal;
    document.getElementById('representative').value=opt.dataset.rep;
  }else{
    document.getElementById('client_email').value='';
    document.getElementById('postal_code').value='';
    document.getElementById('representative').value='autre';
  }
});
</script>
</body>
</html>
