<?php

function conflitHoraire($pdo, $salle_id, $date, $debut, $fin) {
    $sql = "SELECT * FROM reservations 
            WHERE salle_id = ? AND date_reservation = ? 
            AND statut = 'confirmée'
            AND (
                (heure_debut < ? AND heure_fin > ?) OR
                (heure_debut < ? AND heure_fin > ?) OR
                (? < heure_debut AND ? > heure_fin)
            )";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$salle_id, $date, $fin, $debut, $fin, $debut, $fin, $debut]);
    return $stmt->rowCount() > 0;
}

?>