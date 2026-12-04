<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Repository\CategorieRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire d'administration d'un événement.
 * La date de création n'y figure pas : elle est renseignée automatiquement.
 */
class EvenementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'champ.titre'])
            ->add('description', TextareaType::class, ['label' => 'champ.description', 'attr' => ['rows' => 5]])
            ->add('dateEvenement', DateTimeType::class, [
                'label' => 'champ.date',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('lieu', TextType::class, ['label' => 'champ.lieu'])
            ->add('nbPlaces', IntegerType::class, ['label' => 'champ.nb_places', 'attr' => ['min' => 1]])
            ->add('prix', NumberType::class, [
                'label' => 'champ.prix',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
            ])
            ->add('categorie', EntityType::class, [
                'label' => 'champ.categorie',
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'placeholder' => 'champ.categorie_choix',
                'query_builder' => fn (CategorieRepository $repository) => $repository->createQueryBuilder('c')->orderBy('c.nom', \SortDirection::Ascending),
            ])
            // Affiche : fichier non mappé, enregistré par le contrôleur (AfficheUploader)
            ->add('affiche', FileType::class, [
                'label' => 'champ.affiche',
                'help' => 'champ.affiche_aide',
                'mapped' => false,
                'required' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Assert\File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxSizeMessage: 'evenement.affiche.max_size',
                        mimeTypesMessage: 'evenement.affiche.mime_types',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,
        ]);
    }
}
