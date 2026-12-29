<?php

declare(strict_types=1);

namespace Mstudio\ContaoGooglemapsBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;

final class ElementsListener
{
    #[AsCallback(table: 'tl_dlh_googlemaps_elements', target: 'list.sorting.child_record')]
    public function listElement(array $row): string
    {
        $rawType = (string) ($row['type'] ?? '');
        $type = (string) ($GLOBALS['TL_LANG']['tl_dlh_googlemaps_elements']['type_options'][$rawType] ?? $rawType);
        $title = htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeType = htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf(
            '<div class="tl_content_left">%s <span style="color:#999;padding-left:3px">[%s]</span></div>',
            $title,
            $safeType
        );
    }
}
