<?php

[$id, $title] = $xoopsDB->fetchRow($result);
list($count) = $this->db->fetchRow($this->db->query($sql));
list(, $second) = $xoopsDB->fetchRow($result);
['id' => $id, 'title' => $title] = $xoopsDB->fetchArray($result);
[$a, $b, $c, $d, $e, $f, $g] = $xoopsDB->fetchRow($result);

?>
-----
<?php

[$id, $title] = $xoopsDB->fetchRow($result) ?: [null, null];
list($count) = $this->db->fetchRow($this->db->query($sql)) ?: [null];
list(, $second) = $xoopsDB->fetchRow($result) ?: [null, null];
['id' => $id, 'title' => $title] = $xoopsDB->fetchArray($result) ?: ['id' => null, 'title' => null];
[$a, $b, $c, $d, $e, $f, $g] = $xoopsDB->fetchRow($result) ?: \array_fill(0, 7, null);

?>
