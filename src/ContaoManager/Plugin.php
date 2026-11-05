<?php
namespace Jonnysp\Pannorama\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;

use Jonnysp\Pannorama\JonnyspPannorama;

class Plugin implements BundlePluginInterface
{
    /**
     * {@inheritdoc}
     */
    public function getBundles(ParserInterface $parser)
    {
        return [
            BundleConfig::create(JonnyspPannorama::class)
                ->setLoadAfter([ContaoCoreBundle::class])
                ->setReplace(['pannorama']),
        ];
    }
}
