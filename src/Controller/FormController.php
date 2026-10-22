<?php

namespace App\Controller;

use App\Entity\AccreditationRequest;
use App\Entity\ContactMessage;
use App\Entity\NewsletterSubscriber;
use App\Form\AccreditationType;
use App\Form\ContactType;
use App\Repository\NewsletterSubscriberRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FormController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(Request $request): Response
    {
        $message = new ContactMessage();
        if ('consultation' === $request->query->get('objet')) {
            $message->setSubject('Contribution à une consultation publique');
        }

        $form = $this->createForm(ContactType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($message);
            $this->entityManager->flush();
            $this->addFlash('success', 'Votre message a bien été envoyé. Nos services vous répondront dans les meilleurs délais.');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('site/contact.html.twig', ['form' => $form]);
    }

    #[Route('/presse/accreditation', name: 'app_accreditation')]
    public function accreditation(Request $request): Response
    {
        $accreditation = new AccreditationRequest();
        $form = $this->createForm(AccreditationType::class, $accreditation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($accreditation);
            $this->entityManager->flush();
            $this->addFlash('success', "Votre demande d'accréditation a été enregistrée. Vous recevrez une réponse par e-mail.");

            return $this->redirectToRoute('app_press');
        }

        return $this->render('site/accreditation.html.twig', ['form' => $form]);
    }

    #[Route('/newsletter', name: 'app_newsletter', methods: ['POST'])]
    public function newsletter(Request $request, NewsletterSubscriberRepository $subscribers, ValidatorInterface $validator): Response
    {
        // Only send the visitor back to a page of this site.
        $referer = strtok((string) $request->headers->get('referer'), '#');
        if (!$referer || !str_starts_with($referer, $request->getSchemeAndHttpHost().'/')) {
            $referer = $this->generateUrl('app_home');
        }
        $redirect = $this->redirect($referer.'#newsletter');

        if (!$this->isCsrfTokenValid('newsletter', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Votre session a expiré, veuillez réessayer.');

            return $redirect;
        }

        $email = mb_strtolower(trim($request->request->getString('email')));
        $errors = $validator->validate($email, [new Assert\NotBlank(), new Assert\Email()]);

        if (\count($errors) > 0 || !$request->request->getBoolean('consent')) {
            $this->addFlash('error', 'Veuillez saisir une adresse e-mail valide et accepter les conditions.');

            return $redirect;
        }

        if (!$subscribers->findOneBy(['email' => $email])) {
            $this->entityManager->persist((new NewsletterSubscriber())->setEmail($email));
            $this->entityManager->flush();
        }
        $this->addFlash('success', "Merci ! Votre inscription à la lettre d'information est confirmée.");

        return $redirect;
    }
}
