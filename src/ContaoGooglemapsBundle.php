<?php

declare(strict_types=1);

namespace Mstudio\ContaoGooglemapsBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class ContaoGooglemapsBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('require_consent')
                    ->defaultTrue()
                    ->info('Lädt Google Maps erst nach aktivem Klick (2-Klick-DSGVO-Overlay).')
                ->end()
                ->scalarNode('privacy_url')
                    ->defaultValue('/datenschutz')
                    ->cannotBeEmpty()
                    ->info('Link zur Datenschutzerklärung im Consent-Overlay.')
                ->end()
            ->end();
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('mstudio_contao_googlemaps.require_consent', $config['require_consent'])
            ->set('mstudio_contao_googlemaps.privacy_url', $config['privacy_url']);

        $container->import('../config/services.yaml');
    }
}
