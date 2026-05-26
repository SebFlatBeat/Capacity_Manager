<?php
header('Content-Type: application/json');

// --- GESTION SÉCURISÉE DES CORS ---
$allowed_origins = [
    'http://localhost',
    'http://localhost:8000', // Port de développement courant
    'http://127.0.0.1',
    'http://127.0.0.1:8000',
    // 'https://votre-domaine-de-production.fr' // À décommenter et remplir en production
];

if (isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
} else {
    // Si l'origine n'est pas autorisée, on bloque la requête.
    // On peut choisir de ne rien renvoyer ou de renvoyer une erreur 403.
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Origin not allowed.']);
    exit;
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestion de la requête pre-flight OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// 1. Inclure la connexion à la base de données
require_once '../config/db.php';

// 2. Récupérer les données de la requête POST
$data = json_decode(file_get_contents('php://input'), true);

// 3. Valider les données reçues
if (!isset($data['id_equipe']) || !isset($data['pi_code']) || !isset($data['points_mco']) || !isset($data['points_tnr'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Données incomplètes.']);
    exit;
}

$id_equipe = $data['id_equipe'];
$pi_code = $data['pi_code'];
// S'assurer que les points sont bien des nombres
$points_mco = is_numeric($data['points_mco']) ? $data['points_mco'] : 0;
$points_tnr = is_numeric($data['points_tnr']) ? $data['points_tnr'] : 0;

// 4. Préparer et exécuter la requête UPSERT
$sql = "
    INSERT INTO capacite_equipe_pi (id_equipe, pi_code, points_mco, points_tnr)
    VALUES ($1, $2, $3, $4)
    ON CONFLICT (id_equipe, pi_code)
    DO UPDATE SET
        points_mco = EXCLUDED.points_mco,
        points_tnr = EXCLUDED.points_tnr;
";

$result = pg_query_params($dbconn, $sql, array($id_equipe, $pi_code, $points_mco, $points_tnr));

// 5. Renvoyer une réponse
if ($result) {
    echo json_encode(['status' => 'success', 'message' => 'Capacité de l\'équipe mise à jour.']);
} else {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Erreur lors de la mise à jour en base de données.', 'db_error' => pg_last_error($dbconn)]);
}

// Fermer la connexion
pg_close($dbconn);
