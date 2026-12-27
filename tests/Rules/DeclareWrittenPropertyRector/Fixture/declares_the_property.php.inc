<?php

namespace Xoops\Rector\Tests\Rules\DeclareWrittenPropertyRector\Fixture;

class WrittenParent
{
    protected $known;
}

class WrittenChild extends WrittenParent
{
    public const LIMIT = 5;
    private $total;

    public function fill($db)
    {
        $this->known = 1;
        $this->total = 2;
        $this->db = $db;
        ++$this->count;
        $this->rows[] = 3;
        $this->map['a']['b'] = 4;
        $other = new class {
            public $x;
            public function set()
            {
                $this->x = 1;
            }
        };
    }
}

?>
-----
<?php

namespace Xoops\Rector\Tests\Rules\DeclareWrittenPropertyRector\Fixture;

class WrittenParent
{
    protected $known;
}

class WrittenChild extends WrittenParent
{
    public const LIMIT = 5;
    private $total;
    public $db;
    public $count;
    public $rows;
    public $map;

    public function fill($db)
    {
        $this->known = 1;
        $this->total = 2;
        $this->db = $db;
        ++$this->count;
        $this->rows[] = 3;
        $this->map['a']['b'] = 4;
        $other = new class {
            public $x;
            public function set()
            {
                $this->x = 1;
            }
        };
    }
}

?>
