<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire de réservation : seul le nombre de places est saisi.
 * L'utilisateur et l'événement sont attribués par le contrôleur, la date par le PrePersist.
 */
class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nbPlaces', IntegerType::class, [
            'label' => 'reservation.nb_places',
            'attr' => ['min' => 1, 'max' => $options['places_restantes']],
            // Impossible de réserver plus de places qu'il n'en reste
            'constraints' => [
                new Assert\LessThanOrEqual(value: $options['places_restantes'], message: 'reservation.nb_places.max'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
        // Nombre de places encore disponibles pour l'événement
        $resolver->setRequired('places_restantes');
        $resolver->setAllowedTypes('places_restantes', 'int');
    }
}
