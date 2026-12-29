<?php

declare(strict_types=1);

namespace Mstudio\ContaoGooglemapsBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FilesModel;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement(type: 'dlh_googlemaps', category: 'media', template: 'content_element/dlh_googlemaps')]
final class GooglemapsController extends AbstractContentElementController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly bool $requireConsent = true,
        private readonly string $privacyUrl = '/datenschutz',
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $size = StringUtil::deserialize($model->dlh_googlemap_size, true);
        $width = max(0, (int) ($size[0] ?? 600));
        $height = max(120, (int) ($size[1] ?? 400));
        $zoom = max(1, min(21, (int) ($model->dlh_googlemap_zoom ?: 10)));
        $mapType = strtoupper((string) ($model->dlh_googlemap_maptype ?: 'ROADMAP'));
        $zoomType = strtoupper((string) ($model->dlh_googlemap_zoomtype ?: 'DEFAULT'));

        $elements = $this->getElements((int) $model->id);
        $center = [] !== $elements ? $this->calculateCenter($elements) : ['lat' => 0.0, 'lng' => 0.0];

        $mapConfig = [
            'mapId' => 'gmap_' . $model->id,
            'apiKey' => trim((string) $model->dlh_googlemap),
            'zoom' => $zoom,
            'center' => $center,
            'mapType' => $mapType,
            'zoomType' => $zoomType,
            'mapUrl' => trim((string) $model->dlh_googlemap_url),
            'elements' => $elements,
        ];

        $template->set('map_id', $mapConfig['mapId']);
        $template->set('width', $width);
        $template->set('height', $height);
        $template->set('zoom', $zoom);
        $template->set('map_type', $mapType);
        $template->set('elements', $elements);
        $template->set('has_elements', [] !== $elements);
        $template->set('has_api_key', '' !== $mapConfig['apiKey']);
        $template->set('require_consent', $this->requireConsent);
        $template->set('privacy_url', $this->privacyUrl);
        $template->set('map_config_json', json_encode($mapConfig, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $template->getResponse();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getElements(int $pid): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT * FROM tl_dlh_googlemaps_elements WHERE pid = :pid AND published = '1' ORDER BY sorting ASC",
            ['pid' => $pid]
        );

        $elements = [];
        foreach ($rows as $row) {
            $type = (string) ($row['type'] ?? '');
            $element = [
                'type' => $type,
                'title' => (string) ($row['title'] ?? ''),
                'clickable' => !empty($row['clickable']),
            ];

            switch ($type) {
                case 'MARKER':
                    $coords = $this->parseCoords((string) ($row['singleCoords'] ?? ''));
                    $element['lat'] = $coords[0];
                    $element['lng'] = $coords[1];
                    $element['infoWindow'] = (string) ($row['infoWindow'] ?? '');
                    $element['draggable'] = !empty($row['draggable']);

                    if (!empty($row['iconImg'])) {
                        $icon = FilesModel::findByUuid($row['iconImg']);
                        if (null !== $icon) {
                            $element['icon'] = '/' . ltrim($icon->path, '/');
                        }
                    }
                    break;

                case 'POLYLINE':
                case 'POLYGON':
                    $element['path'] = $this->parseMultiCoords((string) ($row['multiCoords'] ?? ''));
                    $element['strokeColor'] = $this->normalizeHex((string) ($row['strokeColor'] ?? ''), '#000000');
                    $element['strokeWeight'] = (int) ($row['strokeWeight'] ?? 2);
                    $element['strokeOpacity'] = (float) ($row['strokeOpacity'] ?? 1.0);

                    if ('POLYGON' === $type) {
                        $element['fillColor'] = $this->normalizeHex((string) ($row['fillColor'] ?? ''), '#000000');
                        $element['fillOpacity'] = (float) ($row['fillOpacity'] ?? 0.35);
                    }
                    break;

                case 'CIRCLE':
                    $coords = $this->parseCoords((string) ($row['singleCoords'] ?? ''));
                    $element['lat'] = $coords[0];
                    $element['lng'] = $coords[1];
                    $element['radius'] = (float) ($row['radius'] ?? 0);
                    $element['strokeColor'] = $this->normalizeHex((string) ($row['strokeColor'] ?? ''), '#000000');
                    $element['strokeWeight'] = (int) ($row['strokeWeight'] ?? 2);
                    $element['strokeOpacity'] = (float) ($row['strokeOpacity'] ?? 1.0);
                    $element['fillColor'] = $this->normalizeHex((string) ($row['fillColor'] ?? ''), '#000000');
                    $element['fillOpacity'] = (float) ($row['fillOpacity'] ?? 0.35);
                    break;

                case 'RECTANGLE':
                    $element['bounds'] = $this->parseBounds((string) ($row['bounds'] ?? ''));
                    $element['strokeColor'] = $this->normalizeHex((string) ($row['strokeColor'] ?? ''), '#000000');
                    $element['strokeWeight'] = (int) ($row['strokeWeight'] ?? 2);
                    $element['strokeOpacity'] = (float) ($row['strokeOpacity'] ?? 1.0);
                    $element['fillColor'] = $this->normalizeHex((string) ($row['fillColor'] ?? ''), '#000000');
                    $element['fillOpacity'] = (float) ($row['fillOpacity'] ?? 0.35);
                    break;

                case 'KML':
                    $element['url'] = (string) ($row['url'] ?? '');
                    break;
            }

            $elements[] = $element;
        }

        return $elements;
    }

    private function normalizeHex(string $color, string $fallback): string
    {
        $clean = ltrim(trim($color), '#');
        if ('' === $clean) {
            return $fallback;
        }

        return '#' . $clean;
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function parseCoords(string $coords): array
    {
        $parts = explode(',', $coords);

        return [
            (float) trim($parts[0] ?? '0'),
            (float) trim($parts[1] ?? '0'),
        ];
    }

    /**
     * @return list<array{lat: float, lng: float}>
     */
    private function parseMultiCoords(string $coords): array
    {
        $lines = preg_split('/\r?\n/', $coords) ?: [];
        $path = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }

            $parts = explode(',', $line);
            $path[] = [
                'lat' => (float) trim($parts[0] ?? '0'),
                'lng' => (float) trim($parts[1] ?? '0'),
            ];
        }

        return $path;
    }

    /**
     * @return array{south: float, west: float, north: float, east: float}
     */
    private function parseBounds(string $bounds): array
    {
        $parts = explode(',', $bounds);

        return [
            'south' => (float) trim($parts[0] ?? '0'),
            'west' => (float) trim($parts[1] ?? '0'),
            'north' => (float) trim($parts[2] ?? '0'),
            'east' => (float) trim($parts[3] ?? '0'),
        ];
    }

    /**
     * @param list<array<string, mixed>> $elements
     * @return array{lat: float, lng: float}
     */
    private function calculateCenter(array $elements): array
    {
        $lats = [];
        $lngs = [];

        foreach ($elements as $element) {
            if (isset($element['lat'], $element['lng'])) {
                $lats[] = (float) $element['lat'];
                $lngs[] = (float) $element['lng'];
            } elseif (isset($element['path']) && is_array($element['path'])) {
                foreach ($element['path'] as $point) {
                    $lats[] = (float) ($point['lat'] ?? 0);
                    $lngs[] = (float) ($point['lng'] ?? 0);
                }
            } elseif (isset($element['bounds']) && is_array($element['bounds'])) {
                $lats[] = ((float) $element['bounds']['south'] + (float) $element['bounds']['north']) / 2;
                $lngs[] = ((float) $element['bounds']['west'] + (float) $element['bounds']['east']) / 2;
            }
        }

        if ([] === $lats) {
            return ['lat' => 0.0, 'lng' => 0.0];
        }

        return [
            'lat' => array_sum($lats) / count($lats),
            'lng' => array_sum($lngs) / count($lngs),
        ];
    }
}
