<?php
// Valais Traductions — traitement du formulaire de contact.
// Envoie le message par e-mail. Répond en JSON quand l'appel vient de js/script.js ;
// sans JavaScript, renvoie vers une petite page de confirmation (ce même fichier).

const MAIL_TO   = 'contact@valaistraductions.ch';          // reçoit les messages
const MAIL_FROM = 'no-reply@valaistraductions.ch';      // doit être une adresse du domaine hébergé

$texts = [
  'fr' => [
    'ok'    => 'Message envoyé. Je vous réponds dès que possible.',
    'error' => 'Le message n’a pas pu être envoyé. Écrivez-moi à contact@valaistraductions.ch.',
    'check' => 'Le message n’est pas parti : indiquez une adresse e-mail valable, un sujet et un message.',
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

$wantsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
$lang      = in_array($_REQUEST['lang'] ?? '', ['fr', 'en', 'de'], true) ? $_REQUEST['lang'] : 'fr';
$t         = $texts[$lang];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name    = cut($_POST['name'] ?? '', 100);
  $email   = cut($_POST['email'] ?? '', 120);
  $subject = cut($_POST['subject'] ?? '', 100);
  $message = cut($_POST['message'] ?? '', 5000);
  $tasks   = array_filter(array_map(fn($x) => cut($x, 80), array_slice((array)($_POST['tasks'] ?? []), 0, 10)));
  // Champ piège, invisible pour un humain. S'il est rempli, le message part quand même,
  // signalé comme douteux : mieux vaut un indésirable de trop qu'une demande perdue.
  $doubtful = cut($_POST['vt_check'] ?? '', 200) !== '';

  $result = 'check';
  if ($subject !== '' && $message !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
    echo json_encode(['ok' => $result === 'ok', 'result' => $result]);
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
<link rel="stylesheet" href="css/style.css">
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
