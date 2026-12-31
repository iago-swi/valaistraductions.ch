<?php
// Valais Traductions — traitement du formulaire de contact.
// Envoie le message par e-mail et répond en JSON à js/script.js. Le formulaire a besoin de
// JavaScript (voir le jeton plus bas) ; sans lui, une petite page (ce même fichier) donne
// l'adresse e-mail.

const MAIL_TO   = 'contact@valaistraductions.ch';          // reçoit les messages
const MAIL_FROM = 'no-reply@valaistraductions.ch';      // doit être une adresse du domaine hébergé

// Frein à l'envoi en masse : au-delà de ces nombres, tous visiteurs confondus, le formulaire
// n'envoie plus rien et invite à écrire directement par e-mail. Les messages douteux (voir
// plus bas) n'ont droit qu'à la moitié de ces places.
const MAX_PER_HOUR = 10;
const MAX_PER_DAY  = 40;

// Jeton : la page du formulaire en demande un à ce fichier (js/script.js) et le joint au
// message. Un message n'est accepté qu'avec un jeton délivré ici, vieux d'au moins quelques
// secondes : un robot qui écrit directement à ce fichier, sans ouvrir la page, n'en a pas.
const TOKEN_MIN_AGE = 3;                // secondes : personne ne remplit le formulaire plus vite
const TOKEN_MAX_AGE = 6 * 3600;         // au-delà, la page en redemande un et renvoie le message

$texts = [
  'fr' => [
    'ok'    => 'Message envoyé. Je vous réponds dès que possible.',
    'error' => 'Le message n’a pas pu être envoyé. Écrivez-moi à contact@valaistraductions.ch.',
    'check' => "Le message n’est pas parti\u{202F}: indiquez une adresse e-mail valable, un sujet et un message.",   // \u{202F} : espace fine insécable
    'js'    => 'Ce formulaire ne fonctionne pas sans JavaScript, qui semble désactivé dans votre navigateur. Écrivez-moi plutôt à contact@valaistraductions.ch.',
    'back'  => 'Retour au formulaire',
    'page'  => 'fr/contact.html',
  ],
  'en' => [
    'ok'    => 'Message sent. I will get back to you as soon as possible.',
    'error' => 'The message could not be sent. Please write to contact@valaistraductions.ch.',
    'check' => 'The message was not sent: please give a valid e-mail address, a subject and a message.',
    'js'    => 'This form does not work without JavaScript, which seems to be switched off in your browser. Please write to contact@valaistraductions.ch instead.',
    'back'  => 'Back to the form',
    'page'  => 'en/contact.html',
  ],
  'de' => [
    'ok'    => 'Nachricht gesendet. Ich melde mich so bald wie möglich bei Ihnen.',
    'error' => 'Die Nachricht konnte nicht gesendet werden. Schreiben Sie mir bitte an contact@valaistraductions.ch.',
    'check' => 'Die Nachricht wurde nicht gesendet: Geben Sie bitte eine gültige E-Mail-Adresse, einen Betreff und eine Nachricht an.',
    'js'    => 'Dieses Formular funktioniert nicht ohne JavaScript, das in Ihrem Browser offenbar ausgeschaltet ist. Schreiben Sie mir bitte an contact@valaistraductions.ch.',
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

// La clé qui signe les jetons. Ce dépôt est public : elle n'est donc pas écrite ici, mais
// déduite de ce fichier tel qu'il est posé sur le serveur (chemin, date, numéro interne),
// trois choses qu'un visiteur ne connaît pas. Elle change à chaque mise en ligne de ce
// fichier ; un jeton délivré juste avant est alors refusé, et la page en redemande un.
// Elle n'a pas à être plus solide : un jeton s'obtient de toute façon en ouvrant la page.
function secretKey(): string {
  return hash('sha256', 'vt-jeton|' . __FILE__ . '|' . @filemtime(__FILE__) . '|' . @fileinode(__FILE__));
}

// Un jeton : l'heure de sa délivrance et sa signature. Il ne contient rien sur le visiteur
// et rien n'est enregistré : la signature suffit à le reconnaître.
function newToken(): string {
  $time = (string) time();
  return $time . '.' . hash_hmac('sha256', $time, secretKey());
}

// L'âge du jeton en secondes, ou null s'il n'a pas été délivré par ce fichier.
function tokenAge(string $token): ?int {
  if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m)) return null;
  if (!hash_equals(hash_hmac('sha256', $m[1], secretKey()), $m[2])) return null;
  return time() - (int) $m[1];
}

// Le message ressemble-t-il à un indésirable ? Chaque indice a un poids, d'après les
// indésirables arrivés par ce formulaire ; il faut trois points. Un client qui joint un lien
// sans cocher de case, ou qui écrit son sujet en majuscules, reste donc en dessous.
// Le message part de toute façon, marqué « [Indésirable ?] » : rien n'est jeté.
function looksLikeSpam(string $name, string $subject, string $message, array $tasks, bool $trapped): bool {
  $points = 0;
  // Le champ piège, invisible pour un humain, est rempli : presque sûrement un robot. Mais
  // un outil de remplissage automatique peut s'y tromper, d'où « marqué » et non « jeté ».
  if ($trapped) $points += 3;
  // Un navigateur envoie toujours du texte bien formé. Sinon, on retire ce qui ne l'est pas
  // pour que les recherches ci-dessous fonctionnent.
  foreach ([&$name, &$subject, &$message] as &$text) {
    if (preg_match('//u', $text) !== 1) {
      $points += 2;
      $text = preg_replace('/[^\x20-\x7E\s]/', '', $text);
    }
  }
  unset($text);

  // Un lien dans le message (1 point) ; un lien dans le nom ou le sujet (2 points).
  $link = '~(?:https?://|www\.)[^\s<>"]+~i';
  if (preg_match($link, $message)) $points += 1;
  if (preg_match($link, $name . ' ' . $subject)) $points += 2;
  // Une page jetable ou une adresse raccourcie, avec ou sans « https:// » (2 points).
  // Seul le nom du site compte : « exemple.ch/t.co/page » n'en est pas une.
  $throwaway = '~(?:(?<=//)|(?<![a-z0-9._@/-]))(?:[a-z0-9-]+\.)*'
             . '(?:telegra\.ph|t\.me|telegram\.me|bit\.ly|tinyurl\.com|cutt\.ly|is\.gd|goo\.gl|rb\.gy|tiny\.cc|shorturl\.at|t\.co|ow\.ly|clck\.ru|vk\.cc)'
             . '(?![a-z0-9-])(?!\.[a-z0-9])~i';
  if (preg_match($throwaway, $name . ' ' . $subject . ' ' . $message)) $points += 2;
  // Le vocabulaire des indésirables reçus (2 points). Un client peut vouloir faire traduire
  // un texte sur ces sujets : seul, cet indice ne suffit pas.
  $words = '~\b(?:crypto\w*|bitcoin|casino|viagra|cialis|porn\w*|forex|backlinks?|passive income|(?:make|earn)\w* (?:money|\$)|gagner de l.argent|geld verdienen)\b~iu';
  if (preg_match($words, $subject . ' ' . $message)) $points += 2;
  // Aucun type de travail coché (1 point).
  if (!$tasks) $points += 1;
  // Un long sujet tout en majuscules (1 point).
  $letters  = (int) preg_match_all('/\p{L}/u', $subject);
  $capitals = (int) preg_match_all('/\p{Lu}/u', $subject);
  if ($letters >= 15 && $capitals / $letters > 0.8) $points += 1;
  // Une somme en dollars, en livres ou en bitcoins dans le sujet (1 point). Les francs et
  // les euros n'en font pas partie : un vrai client peut annoncer un budget.
  if (preg_match('/[$£]\s?\d|\d[\d.,’\' ]*\s?(?:[$£]|(?:USD|BTC)\b)|\b(?:USD|BTC)\s?\d/iu', $subject)) $points += 1;
  // Un message surtout écrit dans un alphabet que le site ne sert pas (2 points).
  $all   = (int) preg_match_all('/\p{L}/u', $message);
  $other = (int) preg_match_all('/[\p{Cyrillic}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Arabic}\p{Thai}\p{Devanagari}]/u', $message);
  if ($all >= 20 && $other / $all > 0.3) $points += 2;

  return $points >= 3;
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
  if (@is_link($file)) return true;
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

// La page du formulaire demande son jeton ici.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['jeton'])) {
  header('Content-Type: application/json; charset=UTF-8');
  header('Cache-Control: no-store');
  header('X-Robots-Tag: noindex');
  echo json_encode(['jeton' => newToken()]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name    = cut($_POST['name'] ?? '', 100);
  $email   = cut($_POST['email'] ?? '', 120);
  $subject = cut($_POST['subject'] ?? '', 100);
  $message = cut($_POST['message'] ?? '', 5000);
  $tasks   = array_filter(array_map(fn($x) => cut($x, 80), array_slice((array)($_POST['tasks'] ?? []), 0, 10)));
  // Deux barrières :
  // 1. le jeton manque, est faux, trop récent ou trop vieux : rien n'est envoyé. La page
  //    (js/script.js) en redemande un et renvoie le message d'elle-même, une fois ;
  // 2. le message ressemble à un indésirable, ou le champ piège (invisible pour un humain)
  //    est rempli : il part quand même, marqué douteux. Rien n'est jeté : mieux vaut un
  //    indésirable de trop qu'une demande perdue.
  $age      = tokenAge(cut($_POST['vt_token'] ?? '', 80));
  $tokenOk  = $age !== null && $age >= TOKEN_MIN_AGE && $age <= TOKEN_MAX_AGE;
  $doubtful = looksLikeSpam($name, $subject, $message, $tasks, cut($_POST['vt_check'] ?? '', 200) !== '');

  $result = 'check';
  $busy   = false;
  $valid  = $subject !== '' && $message !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
  if (!$tokenOk) {
    $result = 'token';
  } elseif ($valid && !underLimit($doubtful)) {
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
  // Sans JavaScript, il n'y a pas de jeton : la page de résultat donne l'adresse e-mail.
  // On y renvoie plutôt que de l'afficher ici, pour qu'un rechargement ne renvoie rien.
  header('Location: contact.php?lang=' . $lang . '&r=' . ($result === 'token' ? 'js' : $result), true, 303);
  exit;
}

// Affichage du résultat. Sans résultat à afficher, on retourne au formulaire.
$result = $_GET['r'] ?? '';
if (!in_array($result, ['ok', 'error', 'check', 'js'], true)) {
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
<link rel="stylesheet" href="css/style.css?v=2.2.1">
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
