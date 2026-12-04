<?php 
use Careminate\Container\Container;
use Careminate\Tests\Fixtures\Container\Dependency;

require dirname(__DIR__) . '/vendor/autoload.php';

$container = new Container();

$dependency = $container->make(Dependency::class);

echo $dependency->name();