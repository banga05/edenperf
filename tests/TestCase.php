<?php

namespace Tests;

use App\Support\Poles;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Poles::flush(); // la liste des pôles est mémorisée : on repart de zéro à chaque test
    }
}
