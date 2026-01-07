<?php

class CouchDBClient
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private string $dbName;

    public function __construct(
        string $host,
        int $port,
        string $username,
        string $password,
        string $dbName
    ) {
        $this->baseUrl = "$host:$port";
        $this->username = $username;
        $this->password = $password;
        $this->dbName = $dbName;
    }

    /**
     * Effectue une requête HTTP vers CouchDB avec cURL
     */
    private function request($method, $path, $data = null) {
        $url = $this->baseUrl . '/' . trim($path, '/');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        // Headers
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        // Authentification si nécessaire
        if (!empty($this->username) && !empty($this->password)) {
            curl_setopt($ch, CURLOPT_USERPWD, "{$this->username}:{$this->password}");
        }

        // Données pour PUT/POST
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("Erreur cURL: $error");
        }

        if (empty($response)) {
            throw new Exception("Réponse vide de CouchDB (HTTP $httpCode)");
        }

        $decoded = json_decode($response, true);

        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Erreur JSON: " . json_last_error_msg());
        }

        // Vérifier les erreurs CouchDB
        if ($httpCode >= 400) {
            $errorMsg = isset($decoded['reason']) ? $decoded['reason'] : (isset($decoded['error']) ? $decoded['error'] : "Erreur HTTP $httpCode");
            throw new Exception("CouchDB Error ($httpCode): $errorMsg");
        }

        return $decoded;
    }

    /**
     * Tester la connexion à CouchDB
     */
    public function testConnection() {
        try {
            $response = $this->request('GET', '/');

            if (isset($response['version'])) {
                return [
                    'success' => true,
                    'version' => $response['version'],
                    'message' => 'CouchDB ' . $response['version'] . ' connecté avec succès'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Réponse invalide de CouchDB'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Initialiser la base de données
     */
    public function initDatabase() {
        try {
            // Vérifier si la DB existe
            try {
                $this->request('GET', $this->dbName);
            } catch (Exception $e) {
                // Créer la DB si elle n'existe pas
                $this->request('PUT', $this->dbName);
            }

            // Créer les documents de design pour les vues
            $this->createDesignDocs();
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Créer les documents de design (vues)
     */
    private function createDesignDocs() {
        $designDoc = [
            '_id' => '_design/reservations',
            'views' => [
                'by_salle' => [
                    'map' => 'function(doc) { if(doc.type === "reservation") emit(doc.salleId, doc); }'
                ],
                'by_date' => [
                    'map' => 'function(doc) { if(doc.type === "reservation") emit(doc.dateDebut, doc); }'
                ],
                'by_user' => [
                    'map' => 'function(doc) { if(doc.type === "reservation") emit(doc.utilisateur, doc); }'
                ]
            ]
        ];

        try {
            $existing = $this->request('GET', "{$this->dbName}/_design/reservations");
            $designDoc['_rev'] = $existing['_rev'];
        } catch (Exception $e) {
            // Design doc n'existe pas, on va le créer
        }

        try {
            $this->request('PUT', "{$this->dbName}/_design/reservations", $designDoc);
        } catch (Exception $e) {
            // Ignorer les erreurs de design doc
        }
    }

    /**
     * Obtenir tous les documents d'un type
     */
    public function getByType($type) {
        try {
            $response = $this->request('GET', "{$this->dbName}/_all_docs?include_docs=true");

            if (!isset($response['rows'])) {
                return [];
            }

            $results = [];
            foreach ($response['rows'] as $row) {
                if (isset($row['doc']) && isset($row['doc']['type']) && $row['doc']['type'] === $type) {
                    $results[] = $row['doc'];
                }
            }

            return $results;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Obtenir un document par ID
     */
    public function getById($id) {
        try {
            return $this->request('GET', "{$this->dbName}/{$id}");
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Créer ou mettre à jour un document
     */
    public function upsert($doc) {
        if (!isset($doc['_id'])) {
            $doc['_id'] = uniqid('doc_');
        }

        try {
            $existing = $this->getById($doc['_id']);
            if ($existing) {
                $doc['_rev'] = $existing['_rev'];
            }
        } catch (Exception $e) {
            // Document n'existe pas
        }

        $response = $this->request('PUT', "{$this->dbName}/{$doc['_id']}", $doc);

        if (!isset($response['ok']) || !$response['ok']) {
            throw new Exception('Erreur lors de la sauvegarde du document');
        }

        return $response;
    }

    /**
     * Supprimer un document
     */
    public function delete($id) {
        try {
            $doc = $this->getById($id);
            if (!$doc) {
                throw new Exception('Document non trouvé');
            }

            $response = $this->request('DELETE', "{$this->dbName}/{$id}?rev={$doc['_rev']}");

            if (!isset($response['ok']) || !$response['ok']) {
                throw new Exception('Erreur lors de la suppression');
            }

            return $response;
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Requête via une vue
     */
    public function queryView($designDoc, $viewName, $options = []) {
        try {
            $query = http_build_query($options);
            $path = "{$this->dbName}/_design/{$designDoc}/_view/{$viewName}";
            if ($query) {
                $path .= "?{$query}";
            }

            $response = $this->request('GET', $path);

            $results = [];
            if (isset($response['rows'])) {
                foreach ($response['rows'] as $row) {
                    $results[] = $row['value'];
                }
            }
            return $results;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Vérifier les conflits de réservation
     */
    public function hasConflict($salleId, $dateDebut, $dateFin, $excludeId = null) {
        $reservations = $this->queryView('reservations', 'by_salle', [
            'key' => json_encode($salleId)
        ]);

        $dateDebutTs = strtotime($dateDebut);
        $dateFinTs = strtotime($dateFin);

        foreach ($reservations as $res) {
            if ($excludeId && $res['_id'] === $excludeId) continue;

            $resDebutTs = strtotime($res['dateDebut']);
            $resFinTs = strtotime($res['dateFin']);

            if ($dateDebutTs < $resFinTs && $dateFinTs > $resDebutTs) {
                return true;
            }
        }

        return false;
    }

    public function initializeSalles() {
        $salles = [
            [
                '_id' => 'salle_001',
                'type' => 'salle',
                'nom' => 'Salle de Réunion A',
                'capacite' => 10,
                'equipements' => ['Projecteur', 'Tableau blanc', 'Climatisation'],
                'localisation' => 'Étage 2'
            ],
            [
                '_id' => 'salle_002',
                'type' => 'salle',
                'nom' => 'Salle de Conférence',
                'capacite' => 50,
                'equipements' => ['Micro', 'Écran géant', 'Système son'],
                'localisation' => 'Étage 3'
            ],
            [
                '_id' => 'salle_003',
                'type' => 'salle',
                'nom' => 'Bureau Collaboratif',
                'capacite' => 8,
                'equipements' => ['WiFi', 'Table interactive'],
                'localisation' => 'Étage 1'
            ],
            [
                '_id' => 'salle_004',
                'type' => 'salle',
                'nom' => 'Salle de Formation',
                'capacite' => 25,
                'equipements' => ['Projecteur', 'Tableaux blancs multiples', 'WiFi'],
                'localisation' => 'Étage 4'
            ],
            [
                '_id' => 'salle_005',
                'type' => 'salle',
                'nom' => 'Salle Polyvalente',
                'capacite' => 40,
                'equipements' => ['Écran géant', 'Système son', 'Tables modulables', 'Climatisation'],
                'localisation' => 'Rez-de-chaussée'
            ]

        ];

        foreach ($salles as $salle) {
            try {
                $existing = $this->getById($salle['_id']);
                if (!$existing) {
                    // La salle n'existe pas, on la crée
                    $this->upsert($salle);
                }
            } catch (Exception $e) {
                error_log("Erreur creation salle {$salle['_id']}: " . $e->getMessage());
            }
        }
    }

}
