<?php

namespace App\Service;

use App\Entity\AccreditationRequest;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Tells the journalist whether the accreditation was granted. The mail is sent right away (not queued),
 * so that the editor is told on screen when it could not leave.
 */
final class AccreditationNotifier
{
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly SiteSettingsProvider $settingsProvider,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(MAILER_DSN)%')]
        private readonly string $dsn,
        #[Autowire('%env(MAILER_FROM)%')]
        private readonly string $from,
    ) {
    }

    /** @return array{string, string}|null flash type and message, null when there is nothing to announce */
    public function notify(AccreditationRequest $request): ?array
    {
        $decision = match ($request->getStatus()) {
            'approved' => 'acceptée',
            'rejected' => 'refusée',
            default => null,
        };
        if (null === $decision) {
            return null;
        }

        $settings = $this->settingsProvider->get();
        $sender = $this->from ?: (string) $settings->getEmail();
        if ('' === $sender) {
            return ['error', 'Aucun e-mail envoyé : aucune adresse d\'expéditeur n\'est configurée. Prévenez le demandeur vous-même.'];
        }

        $email = (new Email())
            ->from(new Address($sender, (string) $settings->getSiteName()))
            ->to(new Address((string) $request->getEmail(), (string) $request->getFullName()))
            ->subject('Votre demande d\'accréditation a été '.$decision)
            ->text(\sprintf(
                "Bonjour %s,\n\nVotre demande d'accréditation pour « %s » a été %s.\n\n%s\n",
                $request->getFullName(),
                $request->getEventName(),
                $decision,
                $settings->getSiteName(),
            ));
        if ($settings->getEmail()) {
            $email->replyTo((string) $settings->getEmail());
        }

        try {
            $this->transport->send($email);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Accreditation e-mail not sent.', ['exception' => $exception]);

            return ['error', 'La décision est enregistrée, mais l\'e-mail n\'a pas pu être envoyé. Prévenez le demandeur vous-même.'];
        }

        // The "null" transport accepts every message and throws it away.
        if (str_starts_with($this->dsn, 'null:')) {
            return ['error', 'La décision est enregistrée, mais l\'envoi d\'e-mails n\'est pas configuré sur le serveur. Prévenez le demandeur vous-même.'];
        }

        return ['success', 'E-mail envoyé à '.$request->getEmail().'.'];
    }
}
