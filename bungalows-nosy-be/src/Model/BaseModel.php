<?php

namespace Bungalows\Model;

use Bungalows\Base;

class BaseModel {
    private $db;


    public function getDb() {
        return $this->db;
    }

    public function __construct() {
        $this->db = Base::ouvrir();
    }
}