<?php
// Valais Traductions — traitement du formulaire de contact.
// Envoie le message par e-mail. Répond en JSON quand l'appel vient de js/script.js ;
// sans JavaScript, renvoie vers une petite page de confirmation (ce même fichier).

const MAIL_TO   = 'contact@valaistraductions.ch';          // reçoit les messages
const MAIL_FROM = 'no-reply@valaistraductions.ch';      // doit être une adresse du domaine hébergé

// Frein à l'envoi en masse : au-delà de ces nombres, tous visiteurs confondus, le formulaire
// n'envoie plus rien et invite à écrire directement par e-mail. Les messages douteux (voir
// plus bas) n'ont droit qu'à la moitié de ces places.
const MAX_PER_HOUR = 10;
const MAX_PER_DAY  = 40;

$texts = [
  'fr' => [
    'ok'    => 'Message envoyé. Je vous réponds dès que possible.',
    'error' => 'Le message n’a pas pu être envoyé. Écrivez-moi à contact@valaistraductions.ch.',
    'check' => "Le message n’est pas parti\u{202F}: indiquez une adresse e-mail valable, un sujet et un message.",   // \u{202F} : espace fine insécable
    'back'  => 'Retour au formulaire',
    'page'  => 'fr/contact.html',
  ],
  'en' => [
    'ok'    => 'Message sent. I will get back to you as soon as possible.',
    'error' => 'The message could not be sent. Please write to contact@valaistraductions.ch.',
    'check' => 'The message was not sent: please give a valid e-mail address, a subject and a message.',
    'back'  => 'Back to the form',
    'page'  => 'en/contact.html',
  ],
  'de' => [
    'ok'    => 'Nachricht gesendet. Ich melde mich so bald wie möglich bei Ihnen.',
    'error' => 'Die Nachricht konnte nicht gesendet werden. Schreiben Sie mir bitte an contact@valaistraductions.ch.',
    'check' => 'Die Nachricht wurde nicht gesendet: Geben Sie bitte eine gültige E-Mail-Adresse, einen Betreff und eine Nachricht an.',
    'back'  => 'Zurück zum Formular',
    'page'  => 'de/kontakt.html',
  ],
];

function cut($value, int $max): string {
  if (!is_string($value)) return '';              // un tableau envoyé à la place d'un texte est ignoré
  $value = trim($value);
  // mbstring n'est pas installé partout : on coupe alors à l'octet plutôt que de planter
  return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

// Compte les envois de l'heure et du jour écoulés, et dit si celui-ci peut encore partir.
// Un message douteux n'a droit qu'à la moitié des places : des robots ne peuvent donc pas, à
// eux seuls, fermer le formulaire aux autres visiteurs.
// Le fichier, hors du site, ne contient que des heures d'envoi : ni adresse IP, ni contenu.
// Son nom dépend de ce fichier-ci (chemin, date, numéro interne) : un autre client du même
// serveur ne peut pas le deviner pour le préparer à notre place. S'il ne peut pas être lu ou
// écrit, on laisse passer : mieux vaut un message de trop qu'une demande perdue.
function underLimit(bool $doubtful): bool {
  $file = rtrim(sys_get_temp_dir(), '/\\') . '/vt-contact-'
        . md5(__FILE__ . '|' . @filemtime(__FILE__) . '|' . @fileinode(__FILE__)) . '.txt';
  if (is_link($file)) return true;
  $h = @fopen($file, 'c+');
  if (!$h) return true;
  // Le verrou n'est tenu que quelques millisecondes ; s'il n'est pas libre après une
  // demi-seconde, on laisse passer plutôt que d'attendre.
  for ($try = 0; !flock($h, LOCK_EX | LOCK_NB); $try++) {
    if ($try >= 10) { fclose($h); return true; }
    usleep(50000);
  }
  $now  = time();
  $sent = [];                                   // une ligne par envoi : « heure » ou « heure d » (douteux)
  foreach (explode("\n", (string) stream_get_contents($h)) as $line) {
    $time = (int) $line;
    if ($time > $now - 86400 && $time <= $now) $sent[] = [$time, substr(rtrim($line), -1) === 'd'];
  }
  $count = fn(int $since, bool $doubtfulOnly): int
    => count(array_filter($sent, fn($s) => $s[0] > $since && (!$doubtfulOnly || $s[1])));
  $ok = $count($now - 3600, false) < MAX_PER_HOUR && $count($now - 86400, false) < MAX_PER_DAY
     && (!$doubtful || ($count($now - 3600, true) < MAX_PER_HOUR / 2 && $count($now - 86400, true) < MAX_PER_DAY / 2));
  if ($ok) $sent[] = [$now, $doubtful];
  ftruncate($h, 0);
  rewind($h);
  fwrite($h, implode("\n", array_map(fn($s) => $s[0] . ($s[1] ? ' d' : ''), $sent)));
  flock($h, LOCK_UN);
  fclose($h);
  return $ok;
}

$wantsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
$lang      = in_array($_REQUEST['lang'] ?? '', ['fr', 'en', 'de'], true) ? $_REQUEST['lang'] : 'fr';
$t         = $texts[$lang];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name    = cut($_POST['name'] ?? '', 100);
  $email   = cut($_POST['email'] ?? '', 120);
  $subject = cut($_POST['subject'] ?? '', 100);
  $message = cut($_POST['message'] ?? '', 5000);
  $tasks   = array_filter(array_map(fn($x) => cut($x, 80), array_slice((array)($_POST['tasks'] ?? []), 0, 10)));
  // Deux indices d'un robot : le champ piège, invisible pour un humain, est rempli ; ou le
  // formulaire est envoyé moins de trois secondes après l'ouverture de la page (durée donnée
  // par js/script.js, absente sans JavaScript). Le message part quand même, signalé comme
  // douteux : mieux vaut un indésirable de trop qu'une demande perdue.
  $seconds  = cut($_POST['vt_t'] ?? '', 6);
  $doubtful = cut($_POST['vt_check'] ?? '', 200) !== '' || (preg_match('/^\d+$/', $seconds) && (int) $seconds < 3);

  $result = 'check';
  $busy   = false;
  $valid  = $subject !== '' && $message !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
  if ($valid && !underLimit($doubtful)) {
    // Trop d'envois : le visiteur voit le message d'erreur, qui donne l'adresse e-mail.
    error_log('Valais Traductions : formulaire de contact suspendu, trop d’envois (' . MAX_PER_HOUR . ' par heure, ' . MAX_PER_DAY . ' par jour).');
    $result = 'error';
    $busy   = true;
  } elseif ($valid) {
    $oneLine = fn(string $s): string => trim(preg_replace('/[\r\n]+/', ' ', $s));   // pas d'injection d'en-têtes
    $title   = ($doubtful ? '[Indésirable ?] ' : '') . 'Valais Traductions – ' . $oneLine($subject);
    $body    = "Nom : $name\nE-mail : $email\nSujet : $subject\nType de travail : " . implode(', ', $tasks)
             . "\nLangue du site : $lang\n\n$message\n";
    $headers = [
      'From'                      => 'Valais Traductions <' . MAIL_FROM . '>',
      'Reply-To'                  => $oneLine($email),
      'MIME-Version'              => '1.0',
      'Content-Type'              => 'text/plain; charset=UTF-8',
      'Content-Transfer-Encoding' => 'base64',              // texte accentué et lignes longues sans souci
    ];
    $encodedTitle = function_exists('mb_encode_mimeheader')
      ? mb_encode_mimeheader($title, 'UTF-8', 'B', "\r\n")
      : '=?UTF-8?B?' . base64_encode($title) . '?=';
    $sent = @mail(MAIL_TO, $encodedTitle, chunk_split(base64_encode($body)), $headers);
    if (!$sent) error_log('Valais Traductions : le message du formulaire de contact n’a pas pu être envoyé.');
    $result = $sent ? 'ok' : 'error';
  }

  if ($wantsJson) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => $result === 'ok', 'result' => $busy ? 'busy' : $result]);
    exit;
  }
  // Sans JavaScript : on renvoie vers la page de résultat, pour qu'un rechargement ne renvoie pas le message.
  header('Location: contact.php?lang=' . $lang . '&r=' . $result, true, 303);
  exit;
}

// Affichage du résultat. Sans résultat à afficher, on retourne au formulaire.
$result = $_GET['r'] ?? '';
if (!in_array($result, ['ok', 'error', 'check'], true)) {
  header('Location: ' . $t['page'], true, 302);
  exit;
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Valais Traductions</title>
<link rel="icon" href="images/favicon.ico" sizes="any">
<link rel="stylesheet" href="css/style.css?v=2.1.0">
</head>
<body>
<header class="masthead">
  <div class="wrap masthead__in">
    <a class="logo" href="<?= $lang ?>/index.html"><img src="images/logo.svg" alt="Valais Traductions" width="272" height="100"></a>
  </div>
</header>
<main class="wrap plain">
  <h1><?= htmlspecialchars($t[$result]) ?></h1>
  <p><a class="btn" href="<?= $t['page'] ?>"><?= htmlspecialchars($t['back']) ?></a></p>
</main>
</body>
</html>
