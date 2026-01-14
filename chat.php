<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

/* ---------------- MEMOIRE ---------------- */
$baseMemoire = [
    "bonjour"  => "Salut ",
    "aurevoir" => "Bye ",
    "merci"    => "De rien "
];

if (!isset($_SESSION['memoire'])) {
    $_SESSION['memoire'] = [];
}

$memoirePropre = [];
foreach (array_merge($baseMemoire, $_SESSION['memoire']) as $k => $v) {
    $memoirePropre[strtolower(trim($k))] = $v;
}
$_SESSION['memoire'] = $memoirePropre;

/* ---------------- ENVOI EMAIL ---------------- */
function envoyerMail($to, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'WardArt69@gmail.com';
        $mail->Password   = 'qtfcfqvuwpkxxrvj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->SMTPDebug  = 0;

        $mail->setFrom('WardArt69@gmail.com', 'Black IA');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = 'Message envoyé par ton Chat IA';
        $mail->Body    = nl2br(htmlspecialchars($message));

        $mail->send();
        return true;
    } catch (Exception $e) {
        return $mail->ErrorInfo;
    }
}

/* ---------------- GOOGLE SEARCH ---------------- */
function google_search($query, $apiKey, $cx, $num = 3) {
    $url = 'https://www.googleapis.com/customsearch/v1?key=' . urlencode($apiKey)
         . '&cx=' . urlencode($cx)
         . '&q=' . urlencode($query)
         . '&num=' . intval($num)
         . '&lr=lang_fr'
         . '&safe=active';

    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 8,
    ];

    $ch = curl_init();
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    curl_close($ch);

    if (!$resp) return ['error' => 'Erreur réseau ou réponse vide'];

    $json = json_decode($resp, true);
    if (isset($json['error'])) return ['error' => $json['error']['message'] ?? 'Erreur API'];

    $results = [];
    if (!empty($json['items'])) {
        foreach ($json['items'] as $item) {
            $results[] = [
                'title' => $item['title'] ?? '',
                'snippet' => $item['snippet'] ?? '',
                'link' => $item['link'] ?? ''
            ];
        }
    }

    return ['items' => $results];
}

/* ---------------- TRAITEMENT MESSAGE ---------------- */
if (isset($_POST['message'])) {
    $msg = trim($_POST['message']);

    /* -------- COMMANDE EMAIL -------- */
    if (stripos($msg, 'email(') === 0 && strpos($msg, '=') !== false) {
        $parties = explode('=', $msg, 2);
        $email = trim(str_ireplace(['email(', ')'], '', $parties[0]));
        $contenu = trim($parties[1]);

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $res = envoyerMail($email, $contenu);
            echo $res === true
                ? "📧 Email envoyé à $email"
                : "❌ Erreur SMTP : $res";
        } else {
            echo "❌ Adresse email invalide";
        }
        exit;
    }

    /* -------- COMMANDE GOOGLE SEARCH -------- */
    if (stripos($msg, 'cherche(') === 0) {
        $question = trim(str_ireplace(['cherche(', ')'], '', $msg));

        if ($question) {
            $apiKey = "AIzaSyBnsPBuuJOsoFX-dujxN8JeKVNnTxzj_PQ"; // ta clé API
            $cx     = "309bcd4f542e2426d"; // ton CSE ID

            $res = google_search($question, $apiKey, $cx, 3);

            if (isset($res['error'])) {
                echo "❌ " . $res['error'];
            } else {
                foreach ($res['items'] as $item) {
                    echo "🔹 <b>{$item['title']}</b><br>{$item['snippet']}<br><a href='{$item['link']}' target='_blank'>Voir la source</a><br><br>";
                }
            }
        } else {
            echo "❌ Question invalide";
        }
        exit;
    }

    /* -------- APPRENTISSAGE -------- */
    if (stripos($msg, 'apprend(') === 0 && strpos($msg, '=') !== false) {
        $parties = explode('=', $msg, 2);
        $question = trim(str_ireplace(['apprend(', ')'], '', $parties[0]));
        $reponse  = trim($parties[1]);

        if ($question && $reponse) {
            $_SESSION['memoire'][$question] = $reponse;
            echo "🧠 Appris avec succès";
        } else {
            echo "❌ Erreur d'apprentissage";
        }
        exit;
    }

    /* -------- RÉPONSE NORMALE -------- */
    $key = strtolower($msg);
    echo $_SESSION['memoire'][$key]
        ?? "Je ne sais pas 🤔. Apprends-moi avec : apprend(question) = réponse";
    exit;
}
?>
