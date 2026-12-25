<?php 
  require_once __DIR__ . "/../config/db.php";
  $pdo = db();
  $stmt = $pdo->prepare('select r.id, c.nom, v.modele, r.date_debut, r.date_fin, r.statut  from reservation r
  join client c on r.client_id = c.id 
  join vehicule v on r.vehicule_id = v.id
  order by id'
  );
  $stmt->execute();
  $stmtKpi = $pdo->prepare('select count(*) as c,
  count(case when statut = "terminee" then 1 end) as t,
  count(case when statut = "en_cours" then 1 end) as e
  from reservation;');
  $stmtKpi->execute();
  $stmtClient = $pdo->prepare('select id,nom,prenom,telephone,ville from client;');
  $stmtClient->execute();
  $stmtVehicules = $pdo->prepare('select * from vehicule;');
  $stmtVehicules->execute();
  $stmtPaiemenet = $pdo->prepare('select p.id, c.nom, c.prenom, p.date_paiement, p.montant, p.mode from paiement p
  join reservation r on p.reservation_id = r.id
  join client c on r.client_id = c.id; 
  ;');
  $stmtPaiemenet->execute();
  $stmtEntretien = $pdo->prepare('select v.marque, v.modele, e.type, e.date_prevue,e.date_realisee, e.cout from entretien e
  join vehicule v on v.id = e.vehicule_id;
  ');
  $stmtEntretien->execute();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kraya · Gestion de location</title>

  <style>
    :root {
      color-scheme: light;
      font-family: "Segoe UI", system-ui, sans-serif;
      --navy: #142638;
      --green: #106653;
      --green-light: #e2f2e9;
      --paper: #ffffff;
      --background: #f4f6f2;
      --muted: #53646f;
      --border: #dce5df;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      background: var(--background);
      color: var(--navy);
    }

    h1, h2, p { margin: 0; }
    a { color: inherit; }
    input, select, textarea, button { font: inherit; }

    :focus-visible {
      outline: 3px solid #b66e22;
      outline-offset: 3px;
    }

    .layout {
      display: grid;
      grid-template-columns: 15rem minmax(0, 1fr);
      min-height: 100vh;
    }

    .sidebar {
      position: sticky;
      top: 0;
      height: 100vh;
      padding: 1.6rem 1rem;
      background: var(--navy);
      color: white;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: .75rem;
      padding: .25rem .5rem 1.6rem;
      text-decoration: none;
    }

    .brand-mark {
      display: grid;
      place-items: center;
      width: 2.6rem;
      height: 2.6rem;
      border-radius: 11px;
      background: #bde8d1;
      color: #153e32;
      font-size: 1.35rem;
      font-weight: 800;
    }

    .brand strong { display: block; font-size: 1.3rem; }
    .brand small { display: block; color: #bfd0dc; }

    .nav {
      display: grid;
      gap: .3rem;
    }

    .nav a {
      padding: .72rem .8rem;
      border-radius: 9px;
      color: #bfd0dc;
      font-weight: 600;
      text-decoration: none;
    }

    .nav a:hover {
      background: #203a4c;
      color: white;
    }

    .layout:not(:has(.screen:is(:target, :has(:target)))) a[href="#reservations"],
    .layout:has(#reservations:is(:target, :has(:target))) .nav a[href="#reservations"],
    .layout:has(#clients:is(:target, :has(:target))) .nav a[href="#clients"],
    .layout:has(#vehicules:is(:target, :has(:target))) .nav a[href="#vehicules"],
    .layout:has(#paiements:is(:target, :has(:target))) .nav a[href="#paiements"],
    .layout:has(#entretiens:is(:target, :has(:target))) .nav a[href="#entretiens"] {
      background: var(--green-light);
      color: #153e32;
    }

    main {
      width: 100%;
      max-width: 82rem;
      margin-inline: auto;
      padding: clamp(1rem, 3.5vw, 3rem);
    }

    .screen { display: none; }
    .screen:first-child,
    .screen:is(:target, :has(:target)) { display: block; }

    main:has(.screen:is(:target, :has(:target)))
    .screen:not(:is(:target, :has(:target))) { display: none; }

    .page-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1.4rem;
    }

    h1 {
      font-size: clamp(2rem, 4vw, 3.3rem);
      line-height: 1.05;
      letter-spacing: -.045em;
    }

    h2 { font-size: 1.12rem; }
    .page-head p { margin-top: .4rem; color: var(--muted); }

    .button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 2.65rem;
      padding: .62rem .95rem;
      border: 1px solid transparent;
      border-radius: 9px;
      background: var(--green);
      color: white;
      font-weight: 650;
      text-decoration: none;
    }

    .button:hover { background: #0b5141; }

    button:disabled {
      background: #e5ebe7;
      color: #4b5c53;
      cursor: not-allowed;
    }

    .stats {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: .75rem;
      margin-bottom: 1rem;
    }

    .stat, .card {
      border: 1px solid var(--border);
      border-radius: 14px;
      background: var(--paper);
    }

    .stat { padding: .9rem 1rem; }
    .stat:first-child { background: var(--green-light); }
    .stat span { display: block; color: var(--muted); font-size: .85rem; }
    .stat strong { display: block; margin-top: .2rem; font-size: 1.8rem; }

    .card { margin-top: 1rem; }
    .card h2 { padding: 1rem 1.2rem; }
    .table-wrap { overflow-x: auto; }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: .9rem;
      text-align: left;
    }

    td, th {
      padding: .78rem 1.2rem;
      border-top: 1px solid var(--border);
      white-space: nowrap;
    }

    thead th { background: #eff4f0; color: #40525d; }
    tbody tr:hover { background: #f7faf8; }
    .amount { text-align: right; font-variant-numeric: tabular-nums; }

    .tag {
      display: inline-block;
      padding: .24rem .5rem;
      border-radius: 7px;
      font-size: .8rem;
      font-weight: 700;
    }

    .en_cours { background: #dcf1e7; color: #135946; }
    .terminee { background: #e6edf6; color: #284b70; }
    .annulee { background: #fae7df; color: #8b3826; }
    .confirmee { background: #fff0d0; color: #734605; }
    .en_attente { background: #d5e2e7; color: #7a6868; }

    .form-card {
      padding: 1.1rem 1.2rem;
      scroll-margin-top: 1rem;
    }

    .form-card h2 { padding: 0; }

    .fields {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: .85rem 1rem;
      margin-block: 1rem;
    }

    label {
      display: grid;
      align-content: start;
      gap: .35rem;
      font-size: .9rem;
      font-weight: 650;
    }

    .wide { grid-column: 1 / -1; }

    input, select, textarea {
      width: 100%;
      min-height: 2.65rem;
      padding: .55rem .65rem;
      border: 1px solid #bacac2;
      border-radius: 8px;
      background: white;
      color: var(--navy);
      font-weight: 400;
    }

    textarea { resize: vertical; }

    .demo-note {
      margin-top: 1rem;
      color: var(--muted);
      font-size: .83rem;
    }

    @media (max-width: 760px) {
      .layout { grid-template-columns: minmax(0, 1fr); }
      .sidebar { position: static; height: auto; padding: .7rem 1rem; }
      .brand { padding: 0 0 .7rem; }
      .nav { display: flex; overflow-x: auto; padding-bottom: .2rem; }
      .nav a { flex: 0 0 auto; padding: .52rem .68rem; }
    }

    @media (max-width: 480px) {
      .fields { grid-template-columns: minmax(0, 1fr); }
      .stats { gap: .4rem; }
      .stat { padding: .65rem; }
      td, th, .card h2 { padding-inline: .8rem; }
      .form-card h2 { padding: 0; }
    }
  </style>
</head>

<body>
  <div class="layout">
    <aside class="sidebar">
      <a class="brand" href="#reservations">
        <span class="brand-mark" aria-hidden="true">K</span>
        <span><strong>Kraya</strong><small>Agence de Nador</small></span>
      </a>

      <nav class="nav" aria-label="Navigation principale">
        <a href="#reservations">Réservations</a>
        <a href="#clients">Clients</a>
        <a href="#vehicules">Véhicules</a>
        <a href="#paiements">Paiements</a>
        <a href="#entretiens">Entretiens</a>
      </nav>
    </aside>

    <main>
      <section class="screen" id="reservations">
        <header class="page-head">
          <div>
            <h1>Réservations</h1>
            <p>Suivez les locations et leurs statuts.</p>
          </div>
          <a class="button" href="#ajouter-reservation">Nouvelle réservation</a>
        </header>

        <div class="stats">
          <?php while($row = $stmtKpi->fetch(PDO::FETCH_BOTH)):?>
          <div class="stat"><span>Réservations</span><strong><?= $row['c']  ?></strong></div>
          <div class="stat"><span>En cours</span><strong><?= $row['e']  ?></strong></div>
          <div class="stat"><span>Terminées</span><strong><?= $row['t']  ?></strong></div>
          <?php endwhile ?>
        </div>

        <section class="card" aria-labelledby="titre-liste-reservations">
          <h2 id="titre-liste-reservations">Liste des réservations</h2>
          <div class="table-wrap" tabindex="0">
            <table>
              <thead>
                <tr>
                  <th scope="col">Réf.</th>
                  <th scope="col">Client</th>
                  <th scope="col">Véhicule</th>
                  <th scope="col">Début</th>
                  <th scope="col">Fin</th>
                  <th scope="col">Statut</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <th class='row'><?= e($row['id']) ?></th>
                    <td><?= e($row['nom']) ?></td>
                    <td><?= e($row['modele']) ?></td>
                    <td><?= e($row['date_debut']) ?></td>
                    <td><?= e($row['date_fin']) ?></td>
                    <td><span class="tag <?= e($row['statut'])?>"><?= e($row['statut'])?></span></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="card form-card" id="ajouter-reservation">
          <h2>Nouvelle réservation</h2>
          <form method="post">
            <div class="fields">
              <label>
                Client
                <select name="client_id" required>
                  <option value="">Choisir un client</option>
                  <?php while($row = $stmtClient->fetch(PDO::FETCH_BOTH)):?>
                    <option value="<?= e($row['id']) ?>>
                      <?= e($row['nom']) ?>
                    </option>
                    <?php endwhile; ?>
                  </select>
              </label>
              <label>
                Véhicule
                <select name="vehicule_id" required>
                  <option value="">Choisir un véhicule</option>
                  <?php while($row = $stmtVehicules->fetch(PDO::FETCH_BOTH)):?>
                  <option value=""><?= e($row['marque']) ?> <?=e($row['modele'])?></option>
                  <?php endwhile; ?>
                </select>
              </label>
              <label>Date de début <input type="date" name="date_debut" required></label>
              <label>Date de fin <input type="date" name="date_fin" required></label>
              <label>
                Tarif par jour (MAD)
                <input type="number" name="prix_jour_mad" min="0" step="0.01" required>
              </label>
              <label>
                Caution (MAD)
                <input type="number" name="caution_mad" min="0" step="0.01" value="0">
              </label>
              <label>
                Statut
                <select name="statut" required>
                  <option value="en_cours">En cours</option>
                  <option value="terminee">Terminée</option>
                  <option value="confirmee">Confirmée</option>
                  <option value="en_attente">En attente</option>
                  <option value="annulee">Annulée</option>
                </select>
              </label>
              <label class="wide">Note <textarea name="note" rows="2"></textarea></label>
            </div>
            <button class="button" type="submit" disabled>Enregistrer la réservation</button>
          </form>
        </section>
      </section>

      <section class="screen" id="clients">
        <header class="page-head">
          <div>
            <h1>Clients</h1>
            <p>Consultez les coordonnées des clients de l’agence.</p>
          </div>
          <a class="button" href="#ajouter-client">Ajouter un client</a>
        </header>

        <section class="card" aria-labelledby="titre-liste-clients">
          <h2 id="titre-liste-clients">Liste des clients</h2>
          <div class="table-wrap" tabindex="0">
            <table>
              <thead>
                <tr>
                  <th scope="col">Nom</th>
                  <th scope="col">Prénom</th>
                  <th scope="col">Téléphone</th>
                  <th scope="col">Ville</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <?php $stmtClient->execute(); while($row = $stmtClient->fetch(PDO::FETCH_BOTH)): ?>
                    <th scope="row"><?= $row['nom']?></th>
                    <td><?= $row['prenom']?></td>
                  <td><?= $row['telephone']?></td>
                  <td><?= $row['ville'] ?? ''; ?></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="card form-card" id="ajouter-client">
          <h2>Nouveau client</h2>
          <form method="post">
            <div class="fields">
              <label>Nom <input name="nom" required></label>
              <label>Prénom <input name="prenom" required></label>
              <label>
                Téléphone
                <input type="tel" name="telephone" pattern="0[67][0-9]{8}"
                       placeholder="06XXXXXXXX" required>
              </label>
              <label>E-mail <input type="email" name="email"></label>
              <label>Ville <input name="ville"></label>
              <label>
                Date d’obtention du permis
                <input type="date" name="obtention_permis_date">
              </label>
            </div>
            <button class="button" type="submit" disabled>Enregistrer le client</button>
          </form>
        </section>
      </section>

      <section class="screen" id="vehicules">
        <header class="page-head">
          <div>
            <h1>Véhicules</h1>
            <p>Consultez le parc et les tarifs de location.</p>
          </div>
          <a class="button" href="#ajouter-vehicule">Ajouter un véhicule</a>
        </header>

        <section class="card" aria-labelledby="titre-liste-vehicules">
          <h2 id="titre-liste-vehicules">Parc automobile</h2>
          <div class="table-wrap" tabindex="0">
            <table>
              <thead>
                <tr>
                  <th scope="col">Immatriculation</th>
                  <th scope="col">Véhicule</th>
                  <th scope="col">Carburant</th>
                  <th scope="col">Kilométrage</th>
                  <th scope="col" class="amount">Tarif par jour</th>
                </tr>
              </thead>
              <tbody>
                <?php $stmtVehicules->execute(); while($row = $stmtVehicules->fetch(PDO::FETCH_BOTH)): ?>
                <tr>
                  <th scope="row"><?= $row['immatriculation']?></th>
                  <td><?= $row['marque']?> <?= $row['modele']?></td>
                  <td><?= $row['carburant']?></td>
                  <td><?= $row['kilometrage']?> Km</td>
                  <td class="amount"><?= $row['prix_jour']?>  Centimes</td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="card form-card" id="ajouter-vehicule">
          <h2>Nouveau véhicule</h2>
          <form method="post">
            <div class="fields">
              <label>
                Immatriculation
                <input name="immatriculation" pattern="[0-9]{5}-[A-Z]-[0-9]"
                       placeholder="10001-A-1" required>
              </label>
              <label>Marque <input name="marque" required></label>
              <label>Modèle <input name="modele" required></label>
              <label>Année <input type="number" name="annee" min="1900" required></label>
              <label>
                Carburant
                <select name="carburant" required>
                  <option value="">Choisir un carburant</option>
                  <option value="essence">Essence</option>
                  <option value="diesel">Diesel</option>
                  <option value="hybride">Hybride</option>
                </select>
              </label>
              <label>Couleur <input name="couleur"></label>
              <label>
                Kilométrage
                <input type="number" name="kilometrage" min="0" value="0" required>
              </label>
              <label>
                Tarif par jour (MAD)
                <input type="number" name="prix_jour_mad" min="200" max="800"
                       step="0.01" required>
              </label>
            </div>
            <button class="button" type="submit" disabled>Enregistrer le véhicule</button>
          </form>
        </section>
      </section>

      <section class="screen" id="paiements">
        <header class="page-head">
          <div>
            <h1>Paiements</h1>
            <p>Consultez les montants encaissés par réservation.</p>
          </div>
          <a class="button" href="#ajouter-paiement">Ajouter un paiement</a>
        </header>

        <section class="card" aria-labelledby="titre-liste-paiements">
          <h2 id="titre-liste-paiements">Paiements enregistrés</h2>
          <div class="table-wrap" tabindex="0">
            <table>
              <thead>
                <tr>
                  <th scope="col">Réservation</th>
                  <th scope="col">Client</th>
                  <th scope="col">Date</th>
                  <th scope="col">Mode</th>
                  <th scope="col" class="amount">Montant</th>
                </tr>
              </thead>
              <tbody>
                <?php while($row = $stmtPaiemenet->fetch(PDO::FETCH_BOTH)):?>
                <tr>
                  <th scope="row"><?= e($row['id']) ?></th>
                  <td><?= e($row['nom']) ?> <?= e($row['prenom']) ?></td>
                  <td><?= e($row['date_paiement']) ?></td>
                  <td><?= e($row['mode']) ?></td>
                  <td class="amount"><?= e($row['montant']) ?></td>
                </tr>
                <?php endwhile;?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="card form-card" id="ajouter-paiement">
          <h2>Nouveau paiement</h2>
          <form method="post">
            <div class="fields">
              <label>
                Réservation
                <select name="reservation_id" required>
                  <option value="">Choisir une réservation</option>
                  <option value="3">R003 · Amine Mansouri</option>
                  <option value="2">R002 · Nadia Amrani</option>
                </select>
              </label>
              <label>Date du paiement <input type="date" name="date_paiement" required></label>
              <label>
                Montant (MAD)
                <input type="number" name="montant_mad" min="0.01" step="0.01" required>
              </label>
              <label>
                Mode de paiement
                <select name="mode" required>
                  <option value="">Choisir un mode</option>
                  <option value="especes">Espèces</option>
                  <option value="carte">Carte</option>
                  <option value="virement">Virement</option>
                </select>
              </label>
            </div>
            <button class="button" type="submit" disabled>Enregistrer le paiement</button>
          </form>
        </section>
      </section>

      <section class="screen" id="entretiens">
        <header class="page-head">
          <div>
            <h1>Entretiens</h1>
            <p>Retrouvez les interventions prévues et réalisées.</p>
          </div>
          <a class="button" href="#ajouter-entretien">Ajouter un entretien</a>
        </header>

        <section class="card" aria-labelledby="titre-liste-entretiens">
          <h2 id="titre-liste-entretiens">Historique d’entretien</h2>
          <div class="table-wrap" tabindex="0">
            <table>
              <thead>
                <tr>
                  <th scope="col">Véhicule</th>
                  <th scope="col">Intervention</th>
                  <th scope="col">Date prévue</th>
                  <th scope="col">Statut</th>
                  <th scope="col" class="amount">Coût</th>
                </tr>
              </thead>
              <tbody>
                <?php while($row = $stmtEntretien->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                  <th scope="row"><?= $row['marque'] ?> <?= $row['modele'] ?></th>
                  <td><?= $row['type'] ?></td>
                  <td><span class="tag planned"><?= $row['date_prevue']  ?? "--" ?> </span></td>
                  <td><span class="tag planned"><?= $row['date_realisee'] ?? "--" ?> </span></td>
                  <td class="amount"><?= $row['cout'] ?></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="card form-card" id="ajouter-entretien">
          <h2>Nouvel entretien</h2>
          <form method="post">
            <div class="fields">
              <label>
                Véhicule
                <select name="vehicule_id" required>
                  <option value="">Choisir un véhicule</option>
                  <option value="1">Renault Clio</option>
                  <option value="2">Dacia Logan</option>
                </select>
              </label>
              <label>Type d’intervention <input name="type" placeholder="Vidange" required></label>
              <label>Date prévue <input type="date" name="date_prevue" required></label>
              <label>Date réalisée <input type="date" name="date_realisee"></label>
              <label>
                Coût (MAD)
                <input type="number" name="cout_mad" min="0" step="0.01">
              </label>
              <label class="wide">Détails <textarea name="detail" rows="2"></textarea></label>
            </div>
            <button class="button" type="submit" disabled>Enregistrer l’entretien</button>
          </form>
        </section>
      </section>

      <p class="demo-note">Données de démonstration. Enregistrement en attente du traitement PHP.</p>
    </main>
  </div>
</body>
</html>