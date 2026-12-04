<?php 
use Careminate\Container\Container;
use Careminate\Tests\Fixtures\Container\Dependency;

require dirname(__DIR__) . '/vendor/autoload.php';

# Create a new container instance
$container = new Container();

# Register the Dependency class in the container
$dependency = $container->make(Dependency::class);

# Call the name method on the Dependency instance and echo the result
echo $dependency->name();