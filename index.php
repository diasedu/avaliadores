<?php



try {
    $pdo = new PDO('mysql:host=localhost;dbname=pessoal', 'root', '1298');

    $query = $pdo->prepare("
        SELECT A.USUARIO_ID   AS AVALIADO_ID, 
               A.USUARIO_NOME AS AVALIADO_NOME, 
               B.USUARIO_ID   AS AVALIADOR_ID, 
               B.USUARIO_NOME AS AVALIADOR_NOME
            FROM TESTES A 
                CROSS JOIN TESTES B
          WHERE A.AREA_ID = 1 
            AND B.AREA_ID = 1
            AND A.USUARIO_ID <> B.USUARIO_ID
          ORDER BY RAND()
        "
    );
    $query->execute();
    $response = $query->fetchAll(PDO::FETCH_ASSOC);
    
    $countAvaliators = 5;

    $matriz = [];

    foreach ($response as $row) {
        $evaluatedId = $row['AVALIADO_ID'];
        $avaliatorId = $row['AVALIADOR_ID'];

        if (!array_key_exists($evaluatedId, $matriz)) {
            $matriz[$evaluatedId] = [
                'AVALIADORES' => [],
                'AVALIANDO'   => []
            ];
        }

        if (!array_key_exists($avaliatorId, $matriz)) {
            $matriz[$avaliatorId] = [
                'AVALIADORES' => [],
                'AVALIANDO'   => []
            ];
        }

        // avaliado já está cheio?
        $avaliatorsFull = count($matriz[$evaluatedId]['AVALIADORES']) >= $countAvaliators;

        // avaliador já está avaliando demais?
        $avaliatingFull = count($matriz[$avaliatorId]['AVALIANDO']) >= $countAvaliators;

        // já existe relação?
        $alreadyExists = in_array($avaliatorId, $matriz[$evaluatedId]['AVALIADORES']);

        if (!$avaliatorsFull && !$avaliatingFull && !$alreadyExists ) {
            // adiciona avaliador ao avaliado
            $matriz[$evaluatedId]['AVALIADORES'][] = $avaliatorId;

            // adiciona avaliado ao avaliador
            $matriz[$avaliatorId]['AVALIANDO'][] = $evaluatedId;
        }
    }
 
    $insert = $pdo->prepare("
        INSERT INTO AVALIADO_AVALIADOR (
            id_avaliado,
            id_avaliador
        ) VALUES (
            :id_avaliado,
            :id_avaliador
        )
    ");

    foreach ($matriz as $avaliadoId => $dados) {
        foreach ($dados['AVALIADORES'] as $avaliadorId) {
            $insert->execute([
                ':id_avaliado'  => $avaliadoId,
                ':id_avaliador' => $avaliadorId
            ]);
        }
    }


} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}