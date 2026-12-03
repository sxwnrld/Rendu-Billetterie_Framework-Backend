<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /** Fuseau horaire des événements, quel que soit le réglage date.timezone de php.ini */
    private const FUSEAU_HORAIRE = 'Europe/Paris';

    /**
     * Fixe le fuseau horaire avant le démarrage de l'application : la comparaison
     * avec « maintenant » (événements à venir ou passés) et l'affichage des dates
     * donnent ainsi le même résultat sur toutes les machines.
     */
    public function boot(): void
    {
        date_default_timezone_set(self::FUSEAU_HORAIRE);

        parent::boot();
    }

    /**
     * @return list<string> An array of allowed values for APP_ENV
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
