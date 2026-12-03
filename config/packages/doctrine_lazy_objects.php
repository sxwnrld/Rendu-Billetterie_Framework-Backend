<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Doctrine : objets paresseux natifs de PHP (proxies des relations).
 * Ils n'existent qu'à partir de PHP 8.4 : on les active seulement si la version
 * le permet, le projet restant installable à partir de PHP 8.2.
 */
return static function (ContainerConfigurator $container): void {
    if (\PHP_VERSION_ID >= 80400) {
        $container->extension('doctrine', [
            'orm' => ['enable_native_lazy_objects' => true],
        ]);
    }
};
