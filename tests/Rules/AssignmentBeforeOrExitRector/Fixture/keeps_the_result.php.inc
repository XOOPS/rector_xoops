<?php

$result = $xoopsDB->query($sql) || exit('Error');
$handle = @opendir($path) || die("Unable to open $path");
$row = Utility::fetchRow($db) || throw new RuntimeException('No row');
$link = mysqli_connect($host) || trigger_error('No connection', E_USER_ERROR);
$this->result = $db->query($sql) || redirect_header('index.php', 3, 'Error');

?>
-----
<?php

($result = $xoopsDB->query($sql)) || exit('Error');
($handle = @opendir($path)) || die("Unable to open $path");
($row = Utility::fetchRow($db)) || throw new RuntimeException('No row');
($link = mysqli_connect($host)) || trigger_error('No connection', E_USER_ERROR);
($this->result = $db->query($sql)) || redirect_header('index.php', 3, 'Error');

?>
