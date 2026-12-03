<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire d'inscription d'un internaute.
 * La date d'inscription et les rôles n'y figurent pas : ils sont gérés automatiquement.
 */
class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label' => 'utilisateur.prenom',
            ])
            ->add('nom', TextType::class, [
                'label' => 'utilisateur.nom',
            ])
            ->add('email', EmailType::class, [
                'label' => 'utilisateur.email',
            ])
            // Mot de passe en clair : non mappé, il est haché dans le contrôleur
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'utilisateur.password.mismatch',
                'first_options' => [
                    'label' => 'utilisateur.password',
                    'help' => 'utilisateur.password_aide',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'utilisateur.password_confirmation',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'utilisateur.password.not_blank'),
                    new Assert\Length(
                        min: 8,
                        max: 4096,
                        minMessage: 'utilisateur.password.min',
                    ),
                    new Assert\Regex(
                        pattern: '/^(?=.*[A-Za-z])(?=.*\d).+$/',
                        message: 'utilisateur.password.regex',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}
