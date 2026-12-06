<?php
require 'config.php';

json_out([
    'specializations' => db()->query('SELECT id, name FROM specializations ORDER BY name')->fetchAll(),
    'subjects'        => db()->query('SELECT id, specialization_id, academic_year, name FROM subjects ORDER BY name')->fetchAll(),
]);
