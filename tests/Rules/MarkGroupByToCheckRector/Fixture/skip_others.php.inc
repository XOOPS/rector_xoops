<?php

$sql = 'SELECT lid, COUNT(*) AS total, MAX(reportid) FROM ' . $table . ' GROUP BY lid';
$sql = 'SELECT * FROM broken WHERE reportid IN (SELECT MAX(reportid) FROM broken GROUP BY lid) ORDER BY reportid DESC';
$sql = "SELECT {$columns} FROM {$table} GROUP BY uid";
$sql = 'SELECT title FROM ' . $table . ' ' . $criteria->renderWhere();
echo 'Please select all columns from the list and group by date';
// TODO GROUP BY: the id is the primary key, checked
$sql = 'SELECT * FROM topic GROUP BY topic_id';

?>
