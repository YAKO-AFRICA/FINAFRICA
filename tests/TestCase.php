<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as creerApplication;
    }

    /**
     * Les modèles ciblent la connexion « mysql ». On la remplace par une base en mémoire
     * pour qu'aucun test ne puisse atteindre la base réelle.
     */
    public function createApplication(): Application
    {
        $app = $this->creerApplication();
        $memoire = ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false];

        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('t', 32)));
        $app['config']->set('database.default', 'mysql');
        $app['config']->set('database.connections.mysql', $memoire);
        $app['config']->set('database.connections.mysql2', $memoire);

        return $app;
    }
}
