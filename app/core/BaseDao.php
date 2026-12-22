<?php

require_once __DIR__ . '/AppDB.php';

/*
|--------------------------------------------------------------------------
| BASE DAO
|--------------------------------------------------------------------------
| Every DAO extends this class and talks to MySQL ONLY through AppDB.
| DAOs never open or commit transactions - services own transactions.
| Obtain DAOs through DaoFactory, never with "new" in a page.
*/

abstract class BaseDao
{
    /** @var AppDB */
    protected $db;

    public function __construct()
    {
        $this->db = AppDB::getInstance();
    }
}
