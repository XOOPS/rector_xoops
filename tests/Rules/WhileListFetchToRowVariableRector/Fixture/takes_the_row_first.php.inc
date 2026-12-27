<?php

while (list($id, $title) = $xoopsDB->fetchRow($result)) {
    echo $title;
}
while (false !== ([$id, $title] = $this->db->fetchRow($result))) {
    echo $title;
}

function named($db, $result)
{
    $row = 1;
    while (['id' => $id] = $db->fetchArray($result)) {
        while (list($sub) = mysqli_fetch_row($other)) {
            echo $id, $sub, $row;
        }
    }
}

?>
-----
<?php

while ($row = $xoopsDB->fetchRow($result)) {
    list($id, $title) = $row;
    echo $title;
}
while (false !== ($row = $this->db->fetchRow($result))) {
    [$id, $title] = $row;
    echo $title;
}

function named($db, $result)
{
    $row = 1;
    while ($dbRow = $db->fetchArray($result)) {
        ['id' => $id] = $dbRow;
        while ($dbRow = mysqli_fetch_row($other)) {
            list($sub) = $dbRow;
            echo $id, $sub, $row;
        }
    }
}

?>
