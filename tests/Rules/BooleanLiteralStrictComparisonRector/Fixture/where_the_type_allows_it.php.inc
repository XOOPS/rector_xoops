<?php

function typed(bool $flag, ?\DateTime $date, \DateTime|false $made, ?\SimpleXMLElement $xml)
{
    if ($flag == true)
        echo 1;
    if (false == $flag)
        echo 2;
    if ($flag != true) {
    }
    if ($date == null)
        echo 3;
    if (null != $date) {
    }
    if ($made == false) {
    }
    if (is_file('a') == true) {
    }
    if ($xml == null || $date == false || $made == null) {
    }
}

?>
-----
<?php

function typed(bool $flag, ?\DateTime $date, \DateTime|false $made, ?\SimpleXMLElement $xml)
{
    if ($flag === true)
        echo 1;
    if (false === $flag)
        echo 2;
    if ($flag !== true) {
    }
    if ($date === null)
        echo 3;
    if (null !== $date) {
    }
    if ($made === false) {
    }
    if (is_file('a') === true) {
    }
    if ($xml == null || $date == false || $made == null) {
    }
}

?>
