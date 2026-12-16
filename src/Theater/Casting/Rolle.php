<?php

declare(strict_types=1);

namespace Theater\Casting;

/**
 * Role row formerly a plain object beside MiniOrm in CastRoleOrm.php.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
class Rolle
{
    /** @var mixed */
    public $id;

    /** @var mixed */
    public $production;

    /** @var mixed */
    public $name;

    /** @var mixed */
    public $tag;

    /** @var mixed */
    public $active;

    /** @var mixed */
    public $alternate;
}
