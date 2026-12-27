<?php

namespace Xoops\Rector\Tests\Rules\DeclareWrittenPropertyRector\Fixture;

class UnknownParentChild extends \NotToBeFound\ParentClass
{
    public function fill()
    {
        $this->value = 1;
    }
}

class WithMagic
{
    public function __set($name, $value)
    {
    }

    public function fill()
    {
        $this->value = 1;
    }
}

#[\AllowDynamicProperties]
class Allowed
{
    public function fill()
    {
        $this->value = 1;
    }
}

class Promoted
{
    public function __construct(private int $value)
    {
        $this->value = $value + 1;
    }
}

class BagOfAnything extends \stdClass
{
    public function fill()
    {
        $this->value = 1;
    }
}

?>
