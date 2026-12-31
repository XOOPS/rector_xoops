<?php

declare(strict_types=1);

[$rating, $size] = $xoopsDB->fetchRow($result);
echo number_format($rating, 2);
echo round($size, 1), floor($row['price']), ceil($size);

?>
-----
<?php

declare(strict_types=1);

[$rating, $size] = $xoopsDB->fetchRow($result);
echo number_format((float) $rating, 2);
echo round((float) $size, 1), floor((float) $row['price']), ceil((float) $size);

?>
