<?php

while ($row = $xoopsDB->fetchRow($result)) {
    [$id] = $row;
}
while (list($key, $value) = $queue->next()) {
    echo $key;
}
if (list($id) = $xoopsDB->fetchRow($result)) {
    echo $id;
}

while (null !== (list($id) = $xoopsDB->fetchRow($result))) {
    echo $id;
}

function readAfterwards($db, $result)
{
    while (list($last) = $db->fetchRow($result)) {
        echo $last;
    }

    return $last;
}

function readInTheNextRound($db, $results)
{
    foreach ($results as $result) {
        if (isset($last)) {
            echo $last;
        }
        while (list($last) = $db->fetchRow($result)) {
        }
    }
}

function hidden($db, $result)
{
    while (list($title) = $db->fetchRow($result)) {
    }

    return compact('title');
}

?>
