<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Admin;

use App\GardenOffer\Application\Command\RequestGardenOfferCommand;
use App\GardenOffer\Application\Handler\RequestGardenOfferHandler;
use App\GardenOffer\Infrastructure\Admin\Dto\NewGardenOfferInput;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AdminRoute(path: '/garden-offers/new', name: 'garden_offer_request_new', options: ['methods' => ['GET', 'POST']])]
final class RequestGardenOfferAdminController extends AbstractController
{
    public function __construct(
        private readonly RequestGardenOfferHandler $handler,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $input = new NewGardenOfferInput();
        $form = $this->createFormBuilder($input, [
            'csrf_protection' => false,
        ])
            ->add('customerEmail', EmailType::class, ['label' => 'Customer email'])
            ->add('gardenAreaM2', IntegerType::class, ['label' => 'Garden area m2'])
            ->add('sunExposure', ChoiceType::class, [
                'choices' => [
                    'Full sun' => 'full_sun',
                    'Partial shade' => 'partial_shade',
                    'Shade' => 'shade',
                ],
            ])
            ->add('soilType', ChoiceType::class, [
                'choices' => [
                    'Sandy' => 'sandy',
                    'Clay' => 'clay',
                    'Loamy' => 'loamy',
                    'Chalky' => 'chalky',
                ],
            ])
            ->add('style', TextType::class)
            ->add('submit', SubmitType::class, ['label' => 'Request offer'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offerId = ($this->handler)(new RequestGardenOfferCommand(
                customerEmail: $input->customerEmail,
                gardenAreaM2: $input->gardenAreaM2,
                sunExposure: $input->sunExposure,
                soilType: $input->soilType,
                style: $input->style,
            ));

            $this->addFlash('success', sprintf('Garden offer %s was requested. The saga will process it asynchronously.', $offerId));

            return $this->redirect($this->adminUrlGenerator
                ->unsetAll()
                ->setController(GardenOfferCrudController::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($offerId)
                ->generateUrl());
        }

        return $this->render('admin/garden_offer/new.html.twig', [
            'form' => $form,
        ]);
    }
}
