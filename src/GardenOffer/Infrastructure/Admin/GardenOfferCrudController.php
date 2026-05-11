<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Admin;

use App\GardenOffer\Domain\Entity\GardenOffer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;

final class GardenOfferCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return GardenOffer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Garden offer')
            ->setEntityLabelInPlural('Garden offers')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->showEntityActionsInlined();
    }

    public function configureActions(Actions $actions): Actions
    {
        $requestOffer = Action::new('requestOffer', 'New offer', 'fa fa-plus')
            ->createAsGlobalAction()
            ->linkToRoute('admin_garden_offer_request_new')
            ->asPrimaryAction();

        return $actions
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::EDIT)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $requestOffer);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnDetail();
        yield EmailField::new('customerEmail');
        yield IntegerField::new('gardenAreaM2', 'Area m2');
        yield TextField::new('sunExposure');
        yield TextField::new('soilType')->hideOnIndex();
        yield TextField::new('style');
        yield TextField::new('status');
        yield ArrayField::new('plantProposal')->onlyOnDetail();
        yield IntegerField::new('calculatedPriceCents')->hideOnIndex();
        yield TextField::new('pdfPath')->hideOnIndex();
        yield TextareaField::new('failureReason')->hideOnIndex();
        yield DateTimeField::new('createdAt')->hideOnForm();
        yield DateTimeField::new('updatedAt')->onlyOnDetail();
        yield DateTimeField::new('completedAt')->onlyOnDetail();
    }
}
