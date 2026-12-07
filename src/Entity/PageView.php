<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Audience of the public site: one row per day, visitor and page. No cookie and no IP address:
 * "visitor" is a keyed hash that changes every day. Written by PageViewListener.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'page_view_unique', columns: ['viewed_on', 'visitor', 'path'])]
class PageView
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $viewedOn;

    #[ORM\Column(length: 32)]
    private string $visitor;

    #[ORM\Column(length: 190)]
    private string $path;

    #[ORM\Column]
    private int $hits = 1;
}
