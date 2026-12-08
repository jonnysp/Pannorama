<?php

namespace Jonnysp\Pannorama\EventListener;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(KernelEvents::REQUEST)]
class BackendAssetsListener
{
    public function __construct(private readonly ScopeMatcher $scopeMatcher)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$this->scopeMatcher->isBackendMainRequest($event)) {
            return;
        }
        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/pannorama.css|static';
        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/pannellum.css|static';
        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/hotspots.css|static';
        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/jonnysppannorama/pannellum.js|static';
    }
}

