<?php

namespace Bungalows\Model;

class BungalowsModel extends BaseModel
{
    public function getById($id) {
        $stmt = $this->getDb()->prepare('SELECT * FROM bungalow WHERE id = :id');

        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch();
    }
}
